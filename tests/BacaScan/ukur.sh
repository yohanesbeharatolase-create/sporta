#!/bin/bash
# Mengukur ketepatan baca scan. Pakai: bash tests/BacaScan/ukur.sh <folder contoh> <setel|uji>
cd "$(dirname "$0")/../.."; t=$(mktemp -d)
for i in 0 1 2; do OMP_THREAD_LIMIT=2 php tests/BacaScan/ukur.php "$1" "$2" $i > $t/$i 2>&1 & done; wait
grep -hv '^#' $t/*; echo; grep -h '^#' $t/* | awk '{a[$1" "$2]+=$3} END {for (k in a) print k, a[k]}' | sort; rm -r $t
