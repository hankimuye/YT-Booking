"""Independent reference vectors, not execution of PHP primitives."""
import ctypes as c
import hashlib
import hmac
import json
import unittest
from datetime import date, datetime, timedelta, timezone
from fractions import Fraction
from calendar import monthrange
from zoneinfo import ZoneInfo
from pathlib import Path

SOURCE = (Path(__file__).resolve().parents[2] / 'yt-booking/src/POC01C/CoreProbe.php').read_text()

def half_away(x):
    x = Fraction(x)
    q, r = divmod(abs(x.numerator), x.denominator)
    return (-1 if x < 0 else 1) * (q + (2*r >= x.denominator))

def anchor(d,n):
    y,m = divmod(d.year*12 + d.month-1+n,12)
    return date(y,m+1,min(d.day,monthrange(y,m+1)[1]))

def local_resolve(naive, zone):
    """Independent fold round-trip; scan only minute-aligned test gaps."""
    zone = ZoneInfo(zone)
    for i in range(181):
        here = naive + timedelta(minutes=i)
        candidates = []
        for fold in (0,1):
            t = here.replace(tzinfo=zone,fold=fold).astimezone(timezone.utc)
            if t.astimezone(zone).replace(tzinfo=None) == here:
                candidates.append(t)
        if candidates: return min(candidates).strftime('%Y-%m-%dT%H:%M:%SZ')
    raise AssertionError('fixture gap outside range')

class Oracle(unittest.TestCase):
    def test_rfc5869(self):
        salt = bytes(range(13)); ikm = bytes([11])*22; info = bytes(range(240,250))
        prk = hmac.new(salt,ikm,hashlib.sha256).digest()
        b1 = hmac.new(prk,info+b'\x01',hashlib.sha256).digest()
        b2 = hmac.new(prk,b1+info+b'\x02',hashlib.sha256).digest()
        expected = (b1+b2)[:42].hex()
        self.assertEqual(expected,'3cb25f25faacd57a90434f64d0362f2a2d2d0a90cf1a5a4c5db02d56ecc4c5bf34007208d5b887185865')
        self.assertIn(expected,SOURCE)

    def test_independent_libsodium_vector(self):
        lib = c.CDLL('libsodium.so.23')
        self.assertGreaterEqual(lib.sodium_init(),0)
        f = lib.crypto_aead_xchacha20poly1305_ietf_encrypt
        f.argtypes = [c.c_void_p,c.POINTER(c.c_ulonglong),c.c_void_p,c.c_ulonglong,c.c_void_p,c.c_ulonglong,c.c_void_p,c.c_void_p,c.c_void_p]
        f.restype=c.c_int
        key=bytes(range(32)); nonce=bytes(range(24)); msg=b'YT Booking POC-01C vector'; aad=b'synthetic-context-v1'
        out=c.create_string_buffer(len(msg)+16); n=c.c_ulonglong()
        self.assertEqual(f(out,c.byref(n),msg,len(msg),aad,len(aad),None,nonce,key),0)
        expected=out.raw[:n.value].hex()
        self.assertEqual(expected,'c7962f3dffbde6c75d23069e841185d87a0408d398b569840d8625122875959603704cdd38ba2ee3fa')
        self.assertIn(expected,SOURCE)

    def test_canonical_hash(self):
        data={'currency':'EUR','minor':'9007199254740993','items':[{'id':'2','enabled':True},{'id':'1','enabled':False}],'memo':'café','expires':None}
        encoded=json.dumps(data,sort_keys=True,ensure_ascii=False,separators=(',',':')).encode()
        expected=hashlib.sha256(encoded).hexdigest()
        self.assertEqual(expected,'41dde31ee2cb2253869036300cef8b73124f2a41f8df6c52aa6a4ff17277b608')
        self.assertIn(expected,SOURCE)

    def test_original_month_and_annual_anchors(self):
        self.assertEqual([anchor(date(2027,1,31),i).isoformat() for i in range(1,5)],
                         ['2027-02-28','2027-03-31','2027-04-30','2027-05-31'])
        self.assertEqual(anchor(date(2028,1,31),1),date(2028,2,29))
        self.assertEqual(anchor(date(2028,2,29),12),date(2029,2,28))
        self.assertEqual(anchor(date(2028,2,29),48),date(2032,2,29))
        self.assertEqual(date(2027,3,26)+timedelta(days=7),date(2027,4,2))

    def test_dst_gap_overlap_and_half_hour(self):
        for local,zone,expected in [
            ('2027-03-28 02:30:00','Europe/Amsterdam','2027-03-28T01:00:00Z'),
            ('2027-10-03 02:15:00','Australia/Lord_Howe','2027-10-02T15:30:00Z'),
            ('2027-10-31 02:30:00','Europe/Amsterdam','2027-10-31T00:30:00Z'),
            ('2027-01-01 09:00:00','Asia/Ho_Chi_Minh','2027-01-01T02:00:00Z')]:
            self.assertEqual(local_resolve(datetime.fromisoformat(local),zone),expected)
            self.assertIn(expected,SOURCE)

    def test_civil_nights_independent_of_elapsed_hours(self):
        tz=ZoneInfo('Europe/Amsterdam')
        for a,b,h in [('2027-03-28','2027-03-29',23),('2027-10-31','2027-11-01',25)]:
            d0=date.fromisoformat(a); d1=date.fromisoformat(b)
            start=datetime.combine(d0,datetime.min.time(),tz).astimezone(timezone.utc)
            end=datetime.combine(d1,datetime.min.time(),tz).astimezone(timezone.utc)
            self.assertEqual((d1-d0).days,1)
            self.assertEqual((end-start).total_seconds(),h*3600)

    def test_property_local_day(self):
        t=datetime(2027,3,28,0,30,tzinfo=timezone.utc)
        self.assertEqual(t.astimezone(ZoneInfo('Asia/Ho_Chi_Minh')).date(),date(2027,3,28))
        self.assertEqual(t.astimezone(ZoneInfo('America/Los_Angeles')).date(),date(2027,3,27))

    def test_exact_rate_and_proration(self):
        for rate,qty,n,d,exponent,expected in [('0.005',2,1,1,2,1),('0.005',1,1,1,2,1),
            ('1.234567',3,2,3,2,247),('0.0005',1,1,1,3,1),('0.5',1,1,1,0,1),
            ('900.00',1,15,30,2,45000),('9999999999999.999999',2**63-1,1,2**63-1,2,10**15)]:
            self.assertEqual(half_away(Fraction(rate)*qty*n*10**exponent/d),expected)

    def test_signed_rounding_and_intermediate(self):
        for a,n,d,expected in [(1,1,2,1),(-1,1,2,-1),(2,1,3,1),(-2,1,3,-1),(1,1,3,0),
            (-1,1,3,0),(5,1,2,3),(2**63-1,2**63-1,2**63-1,2**63-1),
            (-2**63,2**63-1,2**63-1,-2**63)]:
            self.assertEqual(half_away(Fraction(a*n,d)),expected)

    def test_advance_security(self):
        advance=half_away(Fraction(40830,4))
        self.assertEqual(advance,10208)
        self.assertEqual(40830-advance,30622)
        self.assertEqual(advance+15000,25208)
        self.assertEqual(half_away(Fraction(1000000)*Fraction('12.3456')/100),123456)

    def test_residual_allocations(self):
        for total,weights,expected in [(100,[1,1,1],[34,33,33]),(5,[0,2,1],[0,3,2]),
            (2**63-1,[2**63-1]*3,[3074457345618258603,3074457345618258602,3074457345618258602])]:
            exact=[Fraction(total*w,sum(weights)) for w in weights]
            floors=[x.numerator//x.denominator for x in exact]
            leftovers=total-sum(floors)
            order=sorted(range(len(weights)),key=lambda i:(-(exact[i]-floors[i]),i))
            for i in order[:leftovers]:floors[i]+=1
            self.assertEqual(floors,expected)
            self.assertEqual(sum(floors),total)

if __name__ == '__main__':
    unittest.main(verbosity=2)
