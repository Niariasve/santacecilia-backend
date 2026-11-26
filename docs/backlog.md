# Backlog técnico de fase 1

## Pendiente antes del piloto: verificar villas en PostgreSQL

**Estado:** diferido hasta disponer de una instancia PostgreSQL aislada y autorizada. No bloquea el desarrollo local en SQLite.

**Trazabilidad:** RF-US-01 (parcial), HU-US-07 («Villa duplicada»), RNF-18 (evidencia de pruebas; no acredita por sí sola el objetivo de cobertura). La unidad base se verificó en SQLite en el commit `78d1d90`; ese resultado no acredita PostgreSQL.

- [ ] Aplicar la migración de villas en un entorno descartable, sin datos reales y nunca en producción.
- [ ] Verificar que el alta conserva los identificadores con ceros iniciales, que cambiar cualquiera de los tres campos permite una villa distinta y que una inserción directa duplicada se rechaza sin crear una segunda fila.
- [ ] Registrar la evidencia por criterio antes del piloto.
