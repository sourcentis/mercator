"""Aligne l'index du dépôt Helm sur les charts réellement publiés dans les releases GitHub.

Usage : helm_index.py <index publié> <releases.json> <index à écrire>

Chaque version garde ses métadonnées, mais son URL et son empreinte viennent du fichier
mercator-<version>.tgz publié dans une release. Une version sans fichier publié est retirée :
elle ne peut pas être installée.

releases.json : sortie de `gh api --paginate --slurp repos/<owner>/<repo>/releases`.
"""

import hashlib
import json
import sys
import urllib.request

import yaml

CHART = 'mercator'


def sha256(asset):
    # GitHub ne calcule pas l'empreinte des fichiers les plus anciens.
    if asset.get('digest'):
        return asset['digest'].removeprefix('sha256:')
    with urllib.request.urlopen(asset['browser_download_url']) as response:
        return hashlib.sha256(response.read()).hexdigest()


def main(index_path, releases_path, output_path):
    with open(index_path) as f:
        index = yaml.safe_load(f)
    with open(releases_path) as f:
        releases = [release for page in json.load(f) for release in page]

    assets = {
        asset['name']: asset
        for release in releases if not release['draft']
        for asset in release['assets']
    }

    entries = {}
    for entry in index['entries'][CHART]:
        version = entry['version']
        asset = assets.get(f'{CHART}-{version}.tgz')
        if asset is None:
            print(f'{version} : aucun chart publié, version retirée de l\'index')
            continue
        entries[version] = entry | {'urls': [asset['browser_download_url']], 'digest': sha256(asset)}

    if not entries:
        sys.exit('Index vide : publication annulée.')

    index['entries'][CHART] = sorted(entries.values(), key=lambda e: e['version'], reverse=True)
    with open(output_path, 'w') as f:
        yaml.dump(index, f, default_flow_style=False, allow_unicode=True)
    print(f'{len(entries)} versions dans l\'index')


if __name__ == '__main__':
    main(*sys.argv[1:])
