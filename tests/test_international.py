import json
import unittest
from pathlib import Path
import sys
sys.path.insert(0, str(Path(__file__).resolve().parents[1]))
import international


class InternationalService(unittest.TestCase):
    def test_service_areas_describe_the_visible_remote_offer(self):
        service = json.loads(international.schema().removeprefix('<script type="application/ld+json">').removesuffix('</script>'))
        self.assertEqual(service['@type'], 'Service')
        self.assertEqual(service['provider']['@id'], 'https://bkpandey.com/resume.html#person')
        self.assertEqual({x['identifier'] for x in service['areaServed'] if x['@type'] == 'Country'},
                         {'NG', 'GH', 'KE', 'ZA', 'GB', 'CA'})
        self.assertEqual({x['name'] for x in service['areaServed'] if x['@type'] == 'Continent'}, {'Africa', 'Europe'})
        self.assertIn({'@type': 'Place', 'name': 'Worldwide'}, service['areaServed'])
        self.assertNotIn('address', service)
        self.assertEqual(service['availableChannel']['serviceUrl'], 'https://bkpandey.com/#contact')

    def test_region_resources_use_existing_public_routes(self):
        root = Path(__file__).resolve().parents[1] / 'dist'
        for _, _, _, _, _, path, _ in international.REGIONS:
            self.assertTrue((root / path.lstrip('/')).is_file(), path)


if __name__ == '__main__':
    unittest.main()
