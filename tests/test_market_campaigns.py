import json
import re
import sys
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))
import market_campaigns


class MarketCampaigns(unittest.TestCase):
    def test_pages_have_unique_canonical_and_real_evidence_links(self):
        sitemap = (ROOT / 'hosting/bkpandey-private/seo-pages.json').read_text()
        for page, path in zip(market_campaigns.PAGES, market_campaigns.PATHS):
            markup = (ROOT / 'dist' / path.lstrip('/')).read_text()
            self.assertIn(f'rel="canonical" href="https://bkpandey.com{path}"', markup)
            self.assertIn(path, sitemap)
            self.assertIn('Chandigarh, India', markup)
            self.assertIn('/#contact', markup)
            for _, _, link, _ in page['cards']:
                self.assertTrue((ROOT / 'dist' / link.lstrip('/')).is_file(), link)
            schemas = [json.loads(x) for x in re.findall(r'<script type="application/ld\+json">(.*?)</script>', markup)]
            service = next(s for s in schemas if s.get('@type') == 'Service')
            self.assertNotIn('address', service)
            self.assertEqual(service['areaServed']['name'], page['area'])

    def test_campaigns_remain_unfunded_drafts(self):
        plan = json.loads((ROOT / 'marketing/canada-africa-campaigns.json').read_text())
        self.assertIsNone(plan['budget'])
        for campaign in plan['campaigns']:
            self.assertEqual(campaign['state'], 'PAUSED')
            for text in campaign['headlines']:
                self.assertLessEqual(len(text), 30, text)
            for text in campaign['descriptions']:
                self.assertLessEqual(len(text), 90, text)


if __name__ == '__main__':
    unittest.main()
