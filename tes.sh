#!/bin/bash
# Menjalankan semua tes secara paralel, masing-masing di basis data khusus tes.
cd "$(dirname "$0")"; mkdir -p storage/logs/tes; gagal=0; pid=(); nama=(); i=0
db=(sporta_test sporta_b_test sporta_c_test sporta_d_test sporta_e_test sporta_f_test sporta_g_test sporta_h_test sporta_i_test sporta_j_test sporta_k_test)
# Opcache membuat tampilan tidak diurai ulang setiap kali dibuka. Perubahan file tetap selalu diperiksa.
cepat=(-d zend_extension=opcache -d opcache.enable_cli=1 -d opcache.jit=off -d opcache.revalidate_freq=0)
# Tiap bagian punya folder tampilan dan unggahan (TEST_TOKEN) sendiri supaya tidak saling mengganggu saat berjalan bersamaan.
jalan() { # nama bagian, file tes, saringan
  local v="$(pwd -W)/storage/framework/testing/tampilan-$1"; mkdir -p "$v"
  TEST_TOKEN=$((i+1)) VIEW_COMPILED_PATH="$v" DB_DATABASE=${db[$i]} php "${cepat[@]}" vendor/bin/phpunit --no-progress ${3:+--filter "$3"} tests/Feature/$2Test.php > storage/logs/tes/$1.txt 2>&1 &
  pid+=($!); nama+=($1); i=$((i+1)); }
# Bagian 1 memuat paruh pertama daftar tes, bagian 2 semua sisanya.
belah() { local t=($(grep -oE 'function test_\w+' tests/Feature/$1Test.php | cut -d' ' -f2)); local n=$(( (${#t[@]}+1)/2 ))
  jalan $1-1 $1 "::($(IFS='|'; echo "${t[*]:0:$n}"))\$"; jalan $1-2 $1 "::($(IFS='|'; echo "${t[*]:$n}"))\$"; }
jalan AlurSurat AlurSurat; jalan Aksesibilitas Aksesibilitas; jalan Akses Akses; jalan BacaScan BacaScan; jalan UnggahFolder UnggahFolder; belah Dokumen; belah SuratLengkap; belah SampahLog
for p in "${pid[@]}"; do wait $p || gagal=1; done
for f in "${nama[@]}"; do echo "== $f"; grep -vE '^$|^PHPUnit|^Runtime|^Config|vendor' storage/logs/tes/$f.txt | cut -c1-600 | head -50; done; exit $gagal
