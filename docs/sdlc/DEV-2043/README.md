# DEV-2043 · PrestaShop Marketplace: el checkout no abre y el módulo no instala con Mobbex 6.0.0

- **Ticket:** [DEV-2043](https://sugawaycom.atlassian.net/browse/DEV-2043) (origen: [SUGASUP-1837](https://sugawaycom.atlassian.net/browse/SUGASUP-1837))
- **Tipo de trabajo:** error
- **Repos:** mobbexco/prestashop-marketplace (artefactos acá). Referencias sin cambios: mobbexco/prestashop, payments
- **Proceso:** [Sugaway SDLC](https://app.notion.com/p/438bcf82ff6b81ff8999ece94835d6a6)

| Etapa | Archivo | Estado | Aprobado por | Actualizado |
| --- | --- | --- | --- | --- |
| Plan | [plan.md](plan.md) | borrador | — | 2026-12-17 |
| Pruebas y evidencia | [tests.md](tests.md) | borrador | — | 2026-12-17 |
| Revisión de PR | [review.md](review.md) | — | — | — |

## Siguiente paso

Aprobar `plan.md`. El riesgo es alto (nivel Crítico, porque cambia el reparto del split): lo aprueban 2 Tech Leads y el dueño del dominio e-commerce. Si se separa la compatibilidad con 6.0.0 en su propio PR (nivel Estándar), esa parte la aprueba 1 Tech Lead. Mientras tanto, soporte puede avanzar con las acciones del comercio (paso 1 del plan: credenciales y vendedores). `review.md` se genera cuando exista el PR.
