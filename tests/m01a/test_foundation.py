"""Static/package/spec verification; not a PHP/WordPress/MySQL execution harness."""
import hashlib,json,re,sys,unittest,zipfile
from pathlib import Path
ROOT=Path(__file__).resolve().parents[2]; P=ROOT/'yt-booking'
NEW={'src/Platform/Writer.php','src/Platform/Schema.php','src/Platform/Migrator.php','src/Platform/Gateway.php','src/Platform/FoundationAdmin.php','migrations/0001-platform-bootstrap.json','migrations/0002-platform-effects.json'}
CHANGED={'yt-booking.php','src/Diagnostics.php','readme.txt','CHANGELOG.md'}
archive,prior=map(Path,sys.argv[1:3]);sys.argv=sys.argv[:1]
def read(name):return (P/name).read_text()
w=read('src/Platform/Writer.php');s=read('src/Platform/Schema.php');m=read('src/Platform/Migrator.php');g=read('src/Platform/Gateway.php');a=read('src/Platform/FoundationAdmin.php');b=read('yt-booking.php')
ms=[json.loads((P/'migrations'/f).read_bytes()) for f in ['0001-platform-bootstrap.json','0002-platform-effects.json']]
tabs={t['suffix']:t for x in ms for t in x['tables']}
class Foundation(unittest.TestCase):
 def test_package(self):
  with zipfile.ZipFile(archive) as z,zipfile.ZipFile(prior) as old:
   self.assertEqual(len(z.namelist()),34)
   self.assertEqual(set(z.namelist()),set(old.namelist())|{'yt-booking/'+n for n in NEW})
   self.assertIsNone(z.testzip())
   for n in z.namelist():self.assertEqual(z.read(n),(ROOT/n).read_bytes())
 def test_prior_unchanged(self):
  with zipfile.ZipFile(archive) as z,zipfile.ZipFile(prior) as old:
   same=[n for n in old.namelist() if n.removeprefix('yt-booking/') not in CHANGED]
   self.assertEqual(len(same),23)
   for n in same:self.assertEqual(z.read(n),old.read(n))
 def test_versions(self):
  for token in ['Version: 0.1.0-alpha.1','Requires at least: 7.2','Requires PHP: 8.3','GPL-3.0-only']:self.assertIn(token,b)
  self.assertIn('VERSION=2',s)
  self.assertIn("'0.1.0-alpha.1'",read('src/Diagnostics.php'))
 def test_order_and_hash(self):
  self.assertEqual(list(tabs),['runtime_gate','schema_migrations','command_keys','inventory_guard','outbox','jobs','job_attempts','audit_events','abuse_buckets'])
  self.assertEqual([x['target_version'] for x in ms],[1,2])
  for x in ms:
   sha=hashlib.sha256((P/'migrations'/(x['id']+'.json')).read_bytes()).hexdigest()
   self.assertIn("'"+x['id']+"'=>'"+sha+"'",s)
 def test_manifest_types_keys(self):
  for t in tabs.values():
   cols={c['name']:c for c in t['columns']}
   self.assertEqual(len(cols),len(t['columns']))
   self.assertEqual(t['indexes'][0]['name'],'PRIMARY')
   self.assertTrue(t['indexes'][0]['unique'])
   for i in t['indexes']:
    self.assertTrue(all(c in cols for c in i['columns']))
   for c in cols.values():
    self.assertRegex(c['type'],r'^(tinyint unsigned|int unsigned|bigint(?: unsigned)?|datetime\(6\)|mediumtext|char\(64\) ascii|varchar\(\d+\) ascii)$')
    if c['auto']:self.assertEqual(t['indexes'][0]['columns'],[c['name']])
 def test_command_key_shape(self):
  self.assertEqual(tabs['command_keys']['indexes'][0]['columns'],['command_scope','key_hash'])
  cols={c['name']:c for c in tabs['command_keys']['columns']}
  self.assertEqual(cols['key_hash']['type'],'char(64) ascii'); self.assertEqual(cols['input_fingerprint']['type'],'char(64) ascii')
  self.assertFalse(cols['input_fingerprint']['nullable']);self.assertTrue(cols['expiry_at_utc']['nullable'])
 def test_effect_constraints(self):
  self.assertEqual(tabs['outbox']['indexes'][1],{'name':'effect_identity','columns':['source_event_key','effect_kind','target_key','purpose_code'],'unique':True})
  self.assertEqual(tabs['job_attempts']['foreign'],[{'column':'job_id','parent':'jobs','parent_column':'id'}])
  self.assertEqual(tabs['jobs']['indexes'][1]['columns'],['work_key'])
  self.assertTrue(tabs['jobs']['indexes'][1]['unique'])
 def test_schema_prefix_and_metadata(self):
  for t in ('invalid_site_prefix','invalid_identifier','unknown_table','schema_table_collision','schema_columns_mismatch','schema_index_mismatch','schema_foreign_key_mismatch','schema_trigger_collision','ON DELETE RESTRICT ON UPDATE RESTRICT','COLLATE=utf8mb4_unicode_ci','ascii_bin'):
   self.assertIn(t,s)
  self.assertNotIn('wp_ytb_',s)
 def test_transport_guards(self):
  for t in ('MYSQL_CLIENT_FLAGS','db.php','mysqli.reconnect','remote_transport_not_qualified','transip.me','confirmedStagingTransip','MYSQLI_OPT_LOCAL_INFILE','MYSQLI_OPT_READ_TIMEOUT','writer_identity_or_transport_mismatch','writer_not_independent'):
   # Host regex is escaped in PHP.
   if t=='transip.me':self.assertIn('transip\\.me',w)
   else:self.assertIn(t,w)
  self.assertLess(w.index('remote_transport_not_qualified'),w.index('real_connect'))
  self.assertIn('self::identity($db)===$identity',w)
 def test_session_setup_and_failure(self):
  for t in ('READ COMMITTED','STRICT_ALL_TABLES','NO_ZERO_DATE',"'SET SESSION autocommit = 1'",'session_identity_changed','nested_transaction','commit_outcome_unknown','rollback_unconfirmed'):
   self.assertIn(t,w)
  self.assertIn("$this->close(); throw new PlatformFailure('commit_outcome_unknown')",w)
  self.assertIn('$stmt->execute($args)',w)
 def test_migration_lock(self):
  for t in ('GET_LOCK(?,2)','IS_USED_LOCK(?)','RELEASE_LOCK(?)','migration_lock_lost','resume_required','FOR UPDATE'):
   self.assertIn(t,m)
  self.assertLess(m.index('SELECT GET_LOCK'),m.index('$this->ensureTable($tables[0]'))
  self.assertLess(m.index('$version=$this->startGate()'),m.index('$this->ensureTable($tables[1]'))
 def test_recovery_and_journal(self):
  for t in ('applied_table_missing','journal_checksum_or_state_mismatch','orphaned_schema_requires_review','journal_gate_version_mismatch','journal_step_failed','migration_order_mismatch','unexpected_business_rows'):
   self.assertIn(t,m)
  self.assertIn('$this->ensureTable($t,!$already && $n>$verified)',m)
  self.assertIn('$this->recordStep($m,$t[\'suffix\'])',m)
  self.assertNotRegex(s+m,r'\b(DROP TABLE|TRUNCATE TABLE|ALTER TABLE|DELETE FROM)\b')
 def test_gate_never_ready(self):
  self.assertIn('BUSINESS_ENABLED=false',g)
  self.assertIn("state='provisioning'",m)
  self.assertNotIn("SET state='ready'",m)
  self.assertIn('LOCK IN SHARE MODE',g)
  self.assertLess(g.index('self::BUSINESS_ENABLED,\'business_commands_disabled\''),g.index('$s=Writer::open();'))
 def test_keys_bound_and_rollback(self):
  self.assertIn('hash_equals($id->fingerprint',g)
  self.assertIn('command_fingerprint_conflict',g)
  self.assertIn('WHERE command_scope=? AND key_hash=? FOR UPDATE',g)
  self.assertIn('VALUES (?,?,?,?,?,UTC_TIMESTAMP(6),NULL)',g)
  self.assertIn('$s->rollback()',g)
  proof=g[g.index('public static function qualifyCommandKeys'):]
  self.assertNotIn('$s->commit()',proof)
  self.assertIn('command_rollback_failed',proof)
 def test_post_guarded(self):
  for t in ('current_user_can(\'manage_options\')','REQUEST_METHOD','check_admin_referer','is_ssl()','test_confirmed','transip_confirmed','Writer::open($transip)'):
   self.assertIn(t,a)
  self.assertLess(a.index('check_admin_referer'),a.index('Writer::open($transip)'))
  self.assertNotIn('admin_post_nopriv',a)
  self.assertNotIn('update_option(',a)
 def test_no_customer_or_network_side_effect(self):
  for t in ('booking_enabled\'=>false','production_transport_qualified\'=>false','total_checks\'=>20'):
   self.assertIn(t,a)
  self.assertNotRegex(w+s+m+g+a,r'wp_remote_|wp_mail\(|wp_insert_post\(|wp_schedule_|register_rest_route\(')
  self.assertNotIn('Writer::open',b)
  self.assertIn('FoundationAdmin::register()',b)
if __name__=='__main__':unittest.main(verbosity=2)
