# OSecurity Copy Scanner 0.1.0

Tik skaitantis Joomla kopijų skeneris. Jis nekeičia ir netrina tikrinamos svetainės failų.

## Paleidimas

```powershell
python .\osecurity_scan.py "C:\kelias\iki\public_html" --output-dir .\report
```

Su paskutinės patvirtintos kopijos data ir 7 dienų perspėjimo riba:

```powershell
python .\osecurity_scan.py "C:\kelias\iki\public_html" --backup-date "2026-09-01T17:57:00+03:00" --backup-max-age-days 7 --output-dir .\report
```

Pakartotinis skenavimas, palyginant su ankstesne kontroline būsena:

```powershell
python .\osecurity_scan.py "C:\kelias\iki\public_html" --baseline .\baseline\osecurity-report.json --output-dir .\report-new
```

Greitam daliniam taisyklių bandymui galima naudoti `--max-files 5000`. Tokios dalinės ataskaitos negalima laikyti pilna kontroline baze.

Sukuriami `osecurity-report.json` ir `osecurity-report.html`. JSON ataskaitoje yra SHA-256 visų failų žemėlapis, todėl ją reikia saugoti neviešoje, nuo svetainės atskirtoje vietoje. 0.1.0 versija dar nepasirašo ataskaitos kriptografiniu parašu.

## 0.1.0 ribos

- Signatūros yra euristinės ir gali pateikti klaidingų teigiamų rezultatų.
- Windows kopijoje POSIX 777/755 leidimai nėra patikimai atkuriami, todėl leidimų auditas prasmingas Linux serveryje.
- Skeneris netikrina gyvo serverio HTTP atsakų, WAF ar procesų.
- SQL turinio skenavimas ir pasirašytos bazinės būsenos numatyti kitam etapui.


