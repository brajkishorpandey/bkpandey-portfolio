import tempfile
import unittest
from pathlib import Path
import sys
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
from scripts.deploy_ftps import release_files


class ReportingCredentials(unittest.TestCase):
    def test_release_never_contains_reporting_secrets(self):
        with tempfile.TemporaryDirectory() as temp:
            root = Path(temp)
            private = root / 'hosting/bkpandey-private'
            private.mkdir(parents=True)
            for name in ['ga4-credentials.json', 'cloudflare-analytics.json']:
                (private / name).write_text('private-test-canary')
            (private / 'analytics-live.php').write_text('<?php // public source, private runtime')
            files = release_files(root)
            self.assertEqual(set(files), {'bkpandey-private/analytics-live.php'})


if __name__ == '__main__':
    unittest.main()
