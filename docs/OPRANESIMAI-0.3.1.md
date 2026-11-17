# oPranešimai 0.3.1

Mobiliajame vaizde pagrindinis žinutės tekstas 20 px, tamsesnis, su 1.7 eilutės aukščiu ir šviesiu atskiru fonu. Sąrašo teksto ištrauka 18 px. CSS URL ir service worker atnaujinti į 0.3.1.

Administratoriaus siuntimų sąraše prie kiekvieno įrašo yra Ištrinti; šiukšlinėje Atkurti ir Ištrinti galutinai. Gavėjo dėžutėje globalus trynimas rodomas tik įgaliotam siuntėjui savo pranešimams arba superadministratoriui. Patvirtinimas aiškiai nurodo, kad pranešimas paslepiamas nuo visų gavėjų.

Pakeisti failai (projekto šaknies atžvilgiu):
- packages/component/com_opranesimai/media/app/app.js
- packages/component/com_opranesimai/media/app/app.css
- packages/component/com_opranesimai/media/app/index.html
- packages/component/com_opranesimai/media/app/sw.js
- packages/component/com_opranesimai/admin/src/Service/Notices.php
- packages/component/com_opranesimai/site/src/Controller/ApiController.php
- packages/component/com_opranesimai/opranesimai.xml
- packages/plugins/task/opranesimai/opranesimai.xml
- packages/package/pkg_opranesimai/pkg_opranesimai.xml
- docs/OPRANESIMAI-0.3.1.md

Patikra: 390 px naršyklėje su vietiniais testiniais duomenimis patvirtintas 20 px tekstas, nėra horizontalaus perpildymo, sąrašo trynimas ir atkūrimas veikia. API teisių, CSRF, šiukšlinės ciklo, paleidimo, garso nuostatų, service worker ir URL testai praėjo. PHP sintaksė ir ZIP manifestai patikrinti. Fizinio telefono ir gyvos svetainės šiuo bandymu netikrinta.

Build:
```powershell
cd C:\Projektai\oskaraz-suite
powershell -NoProfile -ExecutionPolicy Bypass -File .\build\build-product.ps1 -ProjectRoot C:\Projektai\oskaraz-suite -ProductId notifications_full -Version 0.3.1 -NoOpen
```
Diegti dist/standalone/pkg_opranesimai-0.3.1.zip.
