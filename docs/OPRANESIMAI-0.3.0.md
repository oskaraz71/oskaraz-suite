# oPranešimai 0.3.0

Šaltiniai atnaujinti projekte. Diegimo ZIP generuojamas tuo pačiu build įrankiu:

```powershell
cd C:\Projektai\oskaraz-suite
powershell -NoProfile -ExecutionPolicy Bypass -File .\build\build-product.ps1 -ProjectRoot C:\Projektai\oskaraz-suite -ProductId notifications_full -Version 0.3.0 -NoOpen
```

Įdiegti dist/standalone/pkg_opranesimai-0.3.0.zip per Joomla diegiklį. Vien media failų perkopijavimo nepakanka: naujai šiukšlinei sukuriama atskira lentelė. Esamos žinutės, atsakymai, push raktai ir prenumeratos išsaugomi. SQL atnaujinimas pakartojamas saugiai; diegiklio postflight taip pat užtikrina lentelės sukūrimą senesnėms versijoms be schemos versijos.

## Pakeitimai

- Numatytai garsas ir pageidavimas gauti telefono pranešimus įjungti. Rankinis pasirinkimas saugomas šiame įrenginyje atskirai kiekvienai paskyrai. LocalStorage nesaugomi slaptažodžiai ar žinučių turinys.
- Jei naršyklės pranešimų leidimas jau suteiktas, prenumerata atkuriama automatiškai po prisijungimo. Atsijungimas saugumo sumetimais tebeatšaukia įrenginio prenumeratą, bet pasirinkimas išlieka; prisijungus nereikia dar kartą spausti įjungimo mygtuko. Jei naudotojas pats išjungė pranešimus, jo pasirinkimas gerbiamas.
- Naują telefono leidimą naudotojas vis tiek turi suteikti vieną kartą. Užblokuoto leidimo, OS tylaus režimo ar Netrukdyti programėlė neapeina. Tai nėra pažadas apie garsą VISADA bet kokiomis telefono sąlygomis.
- Atvertoje programėlėje naršyklė gali neleisti garso iki pirmo prisilietimo / klavišo. Dabar jis aktyvuojamas per pirmą įprastą sąveiką be atskiro Įjungti garsą paspaudimo, be bandomojo signalo kiekvieną kartą. Įjungiant garsą rankiniu būdu bandomasis signalas išlieka.
- Garso pasirinkimas perduodamas service worker ir išsaugomas tik kaip on/off, todėl foniniams pranešimams išjungtas garsas irgi gerbiamas palaikomose naršyklėse.
- Įprasta žyma „Pranešimas“, klausimams „Reikia atsakymo“, filtras „Su klausimu“. Taip/Ne atsakymai netapatinami vien su dalyvavimu renginyje. CSV atranka vadinama „Atsakę Taip“.
- Mobiliajame vaizde žinutės tekstas 18 px, peržiūra sąraše 16 px, iki dviejų teksto eilučių.
- Administravimo „Šiukšlinė“: mygtukas „Ištrinti“ siunčia pranešimą į šiukšlinę. Pranešimas dingsta iš visų gavėjų dėžučių ir neperskaitytų skaičiaus. Laukiantys push atšaukiami; jau pristatyto / tiekėjui perduoto perspėjimo atšaukti negalima.
- „Atkurti“ išsaugo gavėjus, skaitymo būsenas ir atsakymus, bet pakartotinai nesiunčia senų push. „Ištrinti galutinai“ su patvirtinimu šalina pranešimą, gavėjų atsakymus ir eilės įrašus; galima tik iš šiukšlinės. Siuntėjas valdo savo siuntimus, super administratorius visus. Nariai šių veiksmų neturi, API taip pat tikrina teises ir CSRF.

## Patikrinta

PHP sintaksė, Joomla MVC suderinamumas, paslaugų / API testai su tikru Joomla Input ir izoliuota SQLite: teisės, CSRF, šiukšlinė, atkūrimas, galutinis trynimas, atsakymų išsaugojimas, eilės atšaukimas. JavaScript testai: numatytos ir išsaugomos nuostatos, automatinė prenumerata su suteiktu leidimu, rankinis išjungimas, garso aktyvavimas, foninio pranešimo tyla, paleidimas, URL normalizavimas. Patikrinta papildomos lentelės SQL idempotencija ir paketo manifestai / failai. MySQL diegimas gyvoje svetainėje ir tikras Android/iPhone pristatymas po šio atnaujinimo dar nebandyti. Nariams testinių žinučių nesiųsta.

Po diegimo uždarykite visas oPranešimų korteles / langus ir atverkite iš naujo, kad aktyvuotųsi naujas service worker. Apačioje turi būti 0.3.0. Jei leidimas dar nesuteiktas, paspauskite „Leisti telefono pranešimus“. Toliau galioja jau nustatytas serverio cron kas minutę.

Naršyklių ribos: https://developer.mozilla.org/en-US/docs/Web/API/Web_Audio_API/Best_practices ir https://developer.mozilla.org/en-US/docs/Web/API/Notifications_API/Using_the_Notifications_API

## Pakeisti failai

- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/opranesimai.xml`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/script.php`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/site/src/Controller/ApiController.php`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/media/app/app.css`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/media/app/app.js`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/media/app/index.html`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/media/app/sw.js`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/admin/sql/install.mysql.utf8.sql`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/admin/sql/uninstall.mysql.utf8.sql`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/admin/src/Controller/DisplayController.php`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/admin/src/Service/Notices.php`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/admin/src/Service/WebPush.php`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/admin/sql/updates/mysql/0.3.0.sql`
- `C:/Projektai/oskaraz-suite/packages/component/com_opranesimai/admin/language/lt-LT/com_opranesimai.sys.ini`
- `C:/Projektai/oskaraz-suite/packages/plugins/task/opranesimai/opranesimai.xml`
- `C:/Projektai/oskaraz-suite/packages/package/pkg_opranesimai/pkg_opranesimai.xml`
- `C:/Projektai/oskaraz-suite/tests/notifications/api.php`
- `C:/Projektai/oskaraz-suite/tests/notifications/migration.py`
- `C:/Projektai/oskaraz-suite/tests/notifications/preferences.cjs`
- `C:/Projektai/oskaraz-suite/tests/notifications/services.php`
- `C:/Projektai/oskaraz-suite/tests/notifications/startup.cjs`
- `C:/Projektai/oskaraz-suite/tests/notifications/trash.php`
- `C:/Projektai/oskaraz-suite/tests/notifications/worker.cjs`
