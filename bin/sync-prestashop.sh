#!/usr/bin/env bash
# Recopie le hub PrestaShop (prestashop/) dans chaque module Saito :
#   prestashop/saitohub/            -> <module>/saitohub/
#   prestashop/controllers/admin/*  -> <module>/controllers/admin/ (contrôleurs communs)
# Les contrôleurs propres au module (ex. AdminSaitoCacheController) ne sont pas touchés.
#
#   bin/sync-prestashop.sh             tous les modules de la liste ci-dessous
#   bin/sync-prestashop.sh saitocache  un seul (nom technique du module)
set -euo pipefail
SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/prestashop"

# nom technique         dossier du module (racine du module, pas du dépôt)
MODULES="
navi                  $HOME/projets/saito-navi-prestashop/navi
saitoaidisclosure     $HOME/projets/saito-ai-disclosure-prestashop/saitoaidisclosure
saitocache            $HOME/projets/saito-cache-prestashop
saitotopbar           $HOME/projets/pmtopbar
"

echo "$MODULES" | while read -r name dir; do
	[ -n "$name" ] || continue
	if [ $# -gt 0 ] && [[ " $* " != *" $name "* ]]; then continue; fi
	if [ ! -f "$dir/$name.php" ]; then
		echo "!! $name : $dir/$name.php introuvable, ignoré" >&2
		continue
	fi
	mkdir -p "$dir/saitohub" "$dir/controllers/admin"
	rsync -a --delete "$SRC/saitohub/" "$dir/saitohub/"
	cp "$SRC/controllers/admin/AdminSaitoController.php" \
	   "$SRC/controllers/admin/AdminSaitoDashboardController.php" \
	   "$SRC/controllers/admin/AdminSaitoDocsController.php" "$dir/controllers/admin/"
	[ -f "$dir/controllers/index.php" ] || cp "$SRC/controllers/index.php" "$dir/controllers/"
	[ -f "$dir/controllers/admin/index.php" ] || cp "$SRC/controllers/admin/index.php" "$dir/controllers/admin/"
	echo "==> $name : hub $(grep -oP "const VERSION = '\K[^']+" "$SRC/saitohub/SaitoHub.php") copié dans ${dir#$HOME/}"
done
