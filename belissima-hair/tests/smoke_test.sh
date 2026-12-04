#!/usr/bin/env bash
# Teste de fumaça da API. Uso: php -S 127.0.0.1:8099 (na raiz do projeto) e depois: bash tests/smoke_test.sh
B=${1:-http://127.0.0.1:8099}; J=$(mktemp); pass=0; fail=0
chk(){ if [[ "$2" == *"$3"* ]]; then echo "OK   $1"; pass=$((pass+1)); else echo "FAIL $1 -> $2"; fail=$((fail+1)); fi; }
TOK=$(curl -s -c $J -b $J $B/api/csrf.php | sed 's/.*"csrf":"\([^"]*\)".*/\1/')
D=$(python3 -c "import datetime as d;x=d.date.today()+d.timedelta(days=3)
while x.weekday()!=2:x+=d.timedelta(days=1)
print(x)")
post(){ curl -s -w " [%{http_code}]" -b $J -H 'Content-Type: application/json' -d "$1" $B/api/appointments.php; }
chk "serviços do banco" "$(curl -s $B/api/services.php)" '"Cabelos"'
chk "sem CSRF -> 403" "$(post "{\"name\":\"A\",\"whatsapp\":\"11912345678\",\"service_id\":1,\"date\":\"$D\"}")" "[403]"
chk "campos inválidos -> 422" "$(post "{\"csrf\":\"$TOK\",\"name\":\"\",\"whatsapp\":\"1\",\"service_id\":9,\"date\":\"2020-01-01\"}")" "[422]"
chk "SQLi no service_id -> 422" "$(post "{\"csrf\":\"$TOK\",\"name\":\"Ana\",\"whatsapp\":\"11912345678\",\"service_id\":\"1 OR 1=1\",\"date\":\"$D\"}")" "[422]"
chk "pedido válido -> 201" "$(post "{\"csrf\":\"$TOK\",\"name\":\"Teste Smoke\",\"whatsapp\":\"11955550000\",\"service_id\":2,\"date\":\"$D\"}")" "[201]"
chk "duplicado detectado" "$(post "{\"csrf\":\"$TOK\",\"name\":\"Teste Smoke\",\"whatsapp\":\"11955550000\",\"service_id\":2,\"date\":\"$D\"}")" '"duplicate":true'
chk "GET -> 405" "$(curl -s -w ' [%{http_code}]' $B/api/appointments.php)" "[405]"
echo "Resultado: $pass ok, $fail falhas"; rm -f $J; [ $fail -eq 0 ]
