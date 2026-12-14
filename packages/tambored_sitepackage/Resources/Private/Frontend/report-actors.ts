const publicActors = new Map([
  ['citizen', 'Ciudadano'],
  ['citizen_account', 'Ciudadano'],
  ['moderator', 'Moderación'],
  ['moderator_withdraw', 'Moderación'],
  ['editorial', 'Equipo editorial'],
  ['revisor_demo', 'Revisión de referencia'],
  ['demo_seed', 'Registro simulado'],
  ['import', 'Importación'],
  ['system', 'Sistema'],
]);

export function reportActorLabel(actor: unknown): string {
  return typeof actor === 'string' && actor ? (publicActors.get(actor) ?? 'Equipo editorial') : '';
}
