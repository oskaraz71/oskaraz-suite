# Oskaraz Build sistema

## Diegimas

Nukopijuokite:

- `build.ps1` į projekto šaknį;
- visą `build` katalogą į `C:\Projektai\oskaraz-suite\build`.

## Paleidimas

```powershell
cd C:\Projektai\oskaraz-suite
powershell -NoProfile -ExecutionPolicy Bypass -File .\build.ps1
```

## Struktūra

- `build/products.json` – produktų registras;
- `build/audit-product.ps1` – struktūros auditas;
- `build/build-product.ps1` – atskiro produkto paketo kūrimas;
- `build/common.ps1` – bendros funkcijos;
- `dist/standalone` – atskiri diegimo paketai;
- `dist/rollback` – rollback paketai.

## Naujo produkto pridėjimas

1. Sukurkite produkto katalogą `packages/component`, `packages/plugin` ar kitoje vietoje.
2. Į `build/products.json` pridėkite naują įrašą.
3. Nurodykite `source`, `manifest`, `packageName`.
4. Nustatykite `enabled: true`.

Pagrindinių PowerShell skriptų keisti nereikia.
