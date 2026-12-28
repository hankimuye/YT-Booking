"""Build the exact POC-02C archive, without external dependencies."""
from pathlib import Path
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED
import sys

ROOT = Path(__file__).resolve().parents[1]
FILES = ("yt-booking.php", "src/Diagnostics.php", "src/DatabaseProbe.php", "src/TransportDiagnostics.php", "src/POC01C/ExactMoney.php",
         "src/POC01C/CalendarMath.php", "src/POC01C/CanonicalCrypto.php", "src/POC01C/CoreProbe.php",
         "src/POC02A/Preview.php", "src/POC02A/NativeAdapter.php", "src/POC02A/IntegrationProbe.php",
         "yootheme/bootstrap.php", "yootheme/elements/booking-preview/element.php",
         "yootheme/elements/booking-preview/template.php", "yootheme/elements/booking-preview/icon.svg",
         "src/POC02B/DemoCatalog.php", "src/POC02B/SourceAdapter.php", "src/POC02B/SourceProbe.php",
         "assets/demo-accommodation.png", "src/POC02C/PresetCatalog.php", "src/POC02C/PresetAdapter.php",
         "src/POC02C/PresetProbe.php", "yootheme/presets/manifest.json", "yootheme/presets/library.js", "readme.txt", "CHANGELOG.md", "LICENSE")
output = Path(sys.argv[1]).resolve()
output.parent.mkdir(parents=True, exist_ok=True)
with ZipFile(output, "w") as z:
    for rel in FILES:
        path = ROOT / "yt-booking" / rel
        info = ZipInfo("yt-booking/" + rel, (2026, 12, 28, 0, 0, 0))
        info.create_system = 3
        info.external_attr = 0o100644 << 16
        z.writestr(info, path.read_bytes(), compress_type=ZIP_DEFLATED, compresslevel=9)
print(output)
