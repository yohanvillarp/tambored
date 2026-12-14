export const PUERTO_MALDONADO = { lat: -12.5933, lng: -69.1891 };

export const CATEGORY_LABELS: Record<string, string> = {
  bache: 'Bache en vía',
  residuos: 'Residuos sólidos',
  inundacion: 'Inundación o aniego',
  alumbrado: 'Alumbrado público',
  senalizacion: 'Señalización vial',
  espacio_publico: 'Espacio público',
  otro: 'Otro',
};

export const publicReportSnapshot: { reports: any[] } = { reports: [] };

export interface PublicReport {
  publicCode: string;
  title: string;
  description: string;
  scope: string;
  status: string;
  category: string;
  latitude: number;
  longitude: number;
  simulated: boolean;
  evidence: Array<{ role: string; url: string }>;
}
