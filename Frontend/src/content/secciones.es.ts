/**
 * Contenu des sections ajoutees a la page d'accueil.
 *
 * Meme regle que `home.es.ts` : tout ce qui touche au catalogue vient de
 * `db/catalog-data.json`, tout ce qui touche au recit vient de la maquette de
 * marque `Sandy Beauty 01.html`. Rien n'est invente.
 */

/* ---------------------------------------------------------------------------
 * Certifications. Reprises telles quelles de la maquette de marque.
 * Ce sont des affirmations verifiables de l'entreprise, pas du remplissage :
 * si l'une d'elles est fausse, elle doit disparaitre, pas etre nuancee.
 * ------------------------------------------------------------------------- */
export const CERTIFICACIONES = [
  { sigle: 'ISO 22716', libelle: 'Buenas practicas de fabricacion cosmetica' },
  { sigle: 'ISO 16128', libelle: 'Indice de origen natural' },
  { sigle: 'ISO 9001', libelle: 'Sistema de gestion de calidad' },
  { sigle: 'OAPI', libelle: 'Marca y formulas registradas' },
  { sigle: 'Lote a hoja', libelle: 'Trazabilidad completa de cada produccion' },
]

/* ---------------------------------------------------------------------------
 * Familles de produits.
 *
 * ATTENTION, les decomptes ci-dessous sont RECALCULES a partir de la table
 * `products`, pas recopies du champ `products_count` des categories. Raison :
 * l'export du 6 aout declare 38 produits en additionnant les `products_count`
 * alors que la table n'en contient que 37. L'ecart vient de la famille
 * "Huiles" de Bella, annoncee a 2 produits pour 1 reellement rattache.
 *
 * Le contrat precise que les decomptes sont TOUJOURS calcules par le serveur :
 * l'API renverra donc probablement 1, et c'est l'instantane qui est perime.
 * A signaler a Mikado pour confirmation. En attendant, on affiche le compte
 * reel : annoncer une famille de 2 produits qui n'en montre qu'un serait
 * visible immediatement par la cliente.
 * ------------------------------------------------------------------------- */
export type Familia = {
  nom: string
  gamme: 'Bella Ecuatoguineana' | 'Sandy Natur'
  slug: string
  produits: number
  exemple: string
}

export const FAMILIAS: Familia[] = [
  { nom: 'Rostro', gamme: 'Bella Ecuatoguineana', slug: 'bella-ecuatoguineana-visage', produits: 6, exemple: 'Serum, creme, eau micellaire, brume' },
  { nom: 'Cuerpo', gamme: 'Bella Ecuatoguineana', slug: 'bella-ecuatoguineana-corps', produits: 4, exemple: 'Gel douche, creme, gommage, serum' },
  { nom: 'Cabello', gamme: 'Bella Ecuatoguineana', slug: 'bella-ecuatoguineana-capillaire', produits: 3, exemple: 'Huile de massage, serum capillaire' },
  { nom: 'Jabones', gamme: 'Bella Ecuatoguineana', slug: 'bella-ecuatoguineana-savons', produits: 4, exemple: 'Savon corps, sel de bain, bombes' },
  { nom: 'Aceites', gamme: 'Bella Ecuatoguineana', slug: 'bella-ecuatoguineana-huiles', produits: 1, exemple: 'Huile de massage 200 ml' },
  { nom: 'Esenciales', gamme: 'Bella Ecuatoguineana', slug: 'bella-ecuatoguineana-essentiels', produits: 5, exemple: 'Parfum, bougie, gel mains, gel intime' },
  { nom: 'Rostro', gamme: 'Sandy Natur', slug: 'sandy-natur-visage', produits: 5, exemple: 'Gel, creme, eau micellaire, baume' },
  { nom: 'Cuerpo', gamme: 'Sandy Natur', slug: 'sandy-natur-corps', produits: 3, exemple: 'Gel douche, creme, gommage' },
  { nom: 'Cabello', gamme: 'Sandy Natur', slug: 'sandy-natur-capillaire', produits: 2, exemple: 'Gel douche double usage, huile' },
  { nom: 'Jabones', gamme: 'Sandy Natur', slug: 'sandy-natur-savons', produits: 4, exemple: 'Savon corps, sel de bain, epices' },
]

/* ---------------------------------------------------------------------------
 * Le procede. Chaque etape correspond a un fait de l'entreprise, pas a une
 * promesse marketing.
 * ------------------------------------------------------------------------- */
export const PROCESO = {
  titre: 'De la hoja a tu piel',
  chapeau:
    'Cinco etapas, ningun intermediario. Cada lote se puede seguir hasta la planta que lo origino.',
  etapes: [
    {
      numero: '01',
      titre: 'La finca',
      corps:
        'Media hectarea piloto en Bioko, moringa y coco. Lo que no crece aqui se compra a productores de la isla, nunca a un importador.',
    },
    {
      numero: '02',
      titre: 'El obrador',
      corps:
        'Primer taller certificado ISO 22716 de Malabo. Transformacion en frio para preservar los activos que el calor destruye.',
    },
    {
      numero: '03',
      titre: 'La formula',
      corps:
        'Cuarenta y cuatro lineas de formulacion, de Sandy Cocomilk a Sandy Kete-Kete. Registradas en la OAPI.',
    },
    {
      numero: '04',
      titre: 'El control',
      corps:
        'Cada lote se identifica y se archiva. Trazabilidad de la hoja al frasco, exigida por la norma, no por el marketing.',
    },
    {
      numero: '05',
      titre: 'La cabina',
      corps:
        'Los mismos aceites se usan en la cabina de Malabo. Lo que aplicamos con las manos es lo que vendemos en frasco.',
    },
  ],
}

/* ---------------------------------------------------------------------------
 * La fondatrice.
 * ------------------------------------------------------------------------- */
export const FUNDADORA = {
  intitule: 'La fundadora',
  nom: 'Sandra Eyang Neogo Belobe',
  role: 'Biologa y herbolaria de Bioko',
  citation:
    'La selva ya sabia. Nosotros solo hemos aprendido a no estropear lo que hace.',
  corps: [
    'Sandy Beauty nacio de una conviccion simple : las plantas de Bioko no necesitan viajar a Europa para volver transformadas en cosmetica. Podian transformarse aqui, con las mismas normas.',
    'Ese fue el trabajo : montar en Malabo un obrador que cumpla la ISO 22716, formar a las manos que lo hacen funcionar, y registrar las formulas para que sigan siendo de aqui.',
  ],
  // PLACEHOLDER : portrait a fournir. Sans image, la section affiche un aplat
  // emeraude avec les initiales, qui tient tout seul.
  portrait: null as string | null,
}

/* ---------------------------------------------------------------------------
 * Cabine de massage. Les trois rituels viennent de la maquette de marque.
 * ------------------------------------------------------------------------- */
export const CABINA = {
  intitule: 'Cabina Malabo',
  chapeau: 'Masajes con los aceites de la casa. Buena Esperanza 1 R15, solo con cita previa.',
  horaires: 'Lunes a sabado, 9:00 a 19:00',
  rituels: [
    {
      nom: 'Ritual Bella con Aceites',
      duree: '90 min',
      corps: 'Ceremonia completa de cuerpo y cuero cabelludo con los siete aceites de la casa.',
    },
    {
      nom: 'Deportivo Recuperacion',
      duree: '60 min',
      corps: 'Descarga muscular profunda para piernas y espalda. Moringa y mentol natural.',
    },
    {
      nom: 'Relajante Esencial',
      duree: '60 min',
      corps: 'Presion ligera, aceite tibio de malamba. Estiramientos asistidos al final.',
    },
  ],
  // La reservation se fait par WhatsApp : c'est le canal reel de l'entreprise,
  // pas un pis-aller. Aucun calendrier n'est promis tant qu'il n'existe pas.
  ctaLibelle: 'Reservar por WhatsApp',
  ctaLien: 'https://wa.me/240555971269',
}

/* ---------------------------------------------------------------------------
 * Livraison et paiement.
 *
 * Cette section dit la verite sur l'etat du service : le paiement en ligne
 * n'est pas encore branche, les commandes se confirment hors ligne. La
 * masquer ferait decouvrir la contrainte au moment du paiement, ce qui est le
 * pire endroit possible.
 * ------------------------------------------------------------------------- */
export const ENTREGA = {
  intitule: 'Entrega y pago',
  livraisons: [
    { zone: 'Malabo', delai: 'Entrega en 24 h, en moto', tarif: '1 500 FCFA' },
    { zone: 'Bata', delai: 'Envio continental', tarif: '5 000 FCFA' },
    { zone: 'Recogida en cabina', delai: 'Buena Esperanza 1 R15', tarif: 'Gratis' },
  ],
  moyens: ['Bange Money', 'Muni Dinero', 'Tarjeta bancaria', 'Efectivo en la entrega'],
  // Formulation exacte de l'etat du service. A modifier le jour ou
  // l'agregateur est branche, pas avant.
  mentionPaiement:
    'El pago en linea se esta integrando. Por ahora, tu pedido se confirma por WhatsApp o telefono en menos de una hora, y se paga en la entrega o por transferencia movil.',
}

/* ---------------------------------------------------------------------------
 * Infolettre. Aucune route ne l'expose dans le contrat d'API : le formulaire
 * est donc inerte et le dit. Un champ qui avale une adresse sans rien en faire
 * est pire que pas de champ du tout.
 * ------------------------------------------------------------------------- */
export const BOLETIN = {
  intitule: 'Boletin Selva',
  corps: 'Un correo al mes : cosechas, nuevas formulas y rituales. Sin spam.',
  champLibelle: 'Tu correo electronico',
  bouton: 'Suscribirme',
  mentionInactive: 'Formulario pendiente de conexion al servidor.',
}
