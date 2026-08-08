/**
 * Contenu de la page d'accueil.
 *
 * TOUT ce qui concerne le catalogue vient de `db/catalog-data.json`, l'export
 * de la base reelle : noms de produits, formats, lignes de formulation,
 * fourchettes de prix, coordonnees de la societe. Rien n'est invente ici.
 *
 * Trois choses a savoir avant de modifier ce fichier :
 *
 * 1. LA MAQUETTE N'EST PAS LE CATALOGUE. `Sandy Beauty 01.html` a la racine du
 *    depot presente des produits espagnols ("Serum Anti-Manchas BIO Cacao
 *    Blanco") qui n'existent dans aucune table. C'etait une maquette de
 *    direction artistique. Le vrai catalogue est en francais, ses noms sont
 *    generiques ("Creme Facial", "Serum Corps") et la differenciation vit dans
 *    les 158 declinaisons. En cas de doute, la base gagne.
 *
 * 2. LES NOMS DE PRODUITS SONT EN FRANCAIS, l'interface est en espagnol. Ce
 *    n'est pas une incoherence a corriger : `name_es` vaut `null` sur les 37
 *    produits, donc l'API sert le francais en repli meme pour `?lang=es`
 *    (voir api-contract.md). L'ecran affichera donc exactement ca tant que les
 *    traductions ne sont pas saisies.
 *
 * 3. CE FICHIER EST PROVISOIRE. La selection ci-dessous est figee le temps que
 *    la boutique existe. Des que `GET /products` est branche, elle disparait.
 *    Une liste de produits recopiee a la main devient fausse au premier
 *    changement de tarif.
 */

import type {
  FooterTemplate,
  HeroTemplate,
  InsightTemplate,
  ProjectTemplate,
  ServiceTemplate,
  TalentTemplate,
  ThemeTemplate,
} from '@/components/templates/human-home'
import { formaterFourchette } from '@/lib/precio'
import type { Prix } from '@/types/catalogue'

/**
 * Habillage du template aux couleurs de la marque.
 *
 * Les hex sont echantillonnes sur le packaging reel, confirme par le champ
 * `packaging` des deux collections en base : "Verre emeraude + finitions
 * dorees" pour Bella, "PETG recyclable + details dores" pour Sandy Natur.
 * Ils sont dupliques ici parce que le template s'habille par variables CSS
 * inline et ne lit pas la couche Tailwind.
 */
export const THEME_SANDY: ThemeTemplate = {
  bg: '#F5F1EB', // creme, fond de page
  ink: '#216B42', // emeraude, texte et structure
  accent: '#C9A86A', // or, uniquement ce qui se distingue
  line: 'rgba(33, 107, 66, 0.12)', // le meme vert, a 12%
  font: "'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif",
  display: "'Cigra', Didot, 'Times New Roman', serif",
}

export const MARQUE = 'Sandy Beauty'

/*
 * Navigation. Chaque ancre correspond a l'`id` reel d'une section : le
 * template fixe les siens (`talents`, `projects`, `services`, `insights`,
 * `contact`), les sections ajoutees portent les leurs.
 * Cinq entrees au maximum : au-dela, la barre deborde sur les ecrans etroits
 * avant meme le menu mobile.
 */
export const NAVIGATION = [
  { libelle: 'Formulas', ancre: '#talents' },
  { libelle: 'Tienda', ancre: '#projects' },
  { libelle: 'Gamas', ancre: '#services' },
  { libelle: 'Cabina', ancre: '#cabina' },
  { libelle: 'Contacto', ancre: '#contact' },
]

export const PANIER_LABEL = 'Carrito'

export const ENCART = {
  title: 'Cabina Malabo',
  line: 'Masajes con los aceites de la casa, solo con cita previa.',
}

export const HERO: HeroTemplate = {
  lines: ['DE LA', 'SELVA'],
  caption: 'biocosmetica de Bioko, de la hoja a tu piel.',
  cats: 'MORINGA. CACAO. COCO. ALOE. KARITE.',
}

/*
 * ---------------------------------------------------------------------------
 * VISUELS : PLACEHOLDERS ASSUMES
 * ---------------------------------------------------------------------------
 * La table `product_images` est VIDE (0 ligne sur 37 produits). Les URL
 * Unsplash ci-dessous sont celles du template d'origine, gardees le temps que
 * Sandy Beauty fournisse ses propres photos. Elles sont appelees par URL,
 * jamais redistribuees.
 *
 * POUR LES REMPLACER : deposer les fichiers dans `public/produits/`, puis
 * remplacer la valeur du champ `image`. C'est tout, aucune autre ligne a
 * toucher. Une entree laissee SANS `image` retombe automatiquement sur le
 * degrade genere par le template, calcule a partir de son champ `hue`.
 */
const provisoire = (id: string, w = 700) =>
  `https://images.unsplash.com/${id}?auto=format&fit=crop&w=${w}&q=80`

/*
 * Le tapis roulant du hero presente les LIGNES DE FORMULATION reelles, celles
 * qui nomment les 158 declinaisons en base. Ce sont les douze plus repandues,
 * avec le nombre de declinaisons qui les portent :
 * Cocomilk 18, Rosi 12, Aloe+ 11, Papaya 9, Relax 9, Whitey 8, Moringa 7,
 * Centella 6, Antimarcas 6, Kete-Kete 6, Limon 6, Curcuma 6.
 *
 * Le libelle du survol (`tag`) est le champ `formulation` de la base, mot pour
 * mot. C'est ce que la marque ecrit elle-meme sur ses fiches.
 */
export const FORMULAS: TalentTemplate[] = [
  { name: 'Cocomilk', tag: 'Lait de coco + beurre', hue: 45, image: provisoire('photo-1580984969071-a8da5656c2fb') },
  { name: 'Rosi', tag: 'Petales de rose', hue: 340, image: provisoire('photo-1596040033229-a9821ebd058d') },
  { name: 'Aloe+', tag: 'Aloe vera + extraits', hue: 130, image: provisoire('photo-1596547609652-9cf5d8d76921') },
  { name: 'Papaya', tag: 'Papaye', hue: 30, image: provisoire('photo-1517282009859-f000ec3b26fe') },
  { name: 'Relax', tag: 'Camomille + huiles essentielles', hue: 55, image: provisoire('photo-1471943311424-646960669fbc') },
  { name: 'Whitey', tag: 'Riz', hue: 50, image: provisoire('photo-1586201375761-83865001e31c') },
  { name: 'Moringa', tag: 'Moringa', hue: 110, image: provisoire('photo-1615485500704-8e990f9900f7') },
  { name: 'Centella', tag: 'Centella asiatica', hue: 120, image: provisoire('photo-1502741224143-90386d7f8c82') },
  { name: 'Antimarcas', tag: 'Cafe', hue: 20, image: provisoire('photo-1447933601403-0c6688de566e') },
  { name: 'Kete-Kete', tag: 'Senna Alata + aloe', hue: 90, image: provisoire('photo-1441974231531-c6227db76b6e') },
  { name: 'Limon', tag: 'Citron + herbes', hue: 65, image: provisoire('photo-1590502593747-42a996133562') },
  { name: 'Curcuma', tag: 'Curcuma', hue: 40, image: provisoire('photo-1615485290382-441e4d049cb5') },
]

/*
 * Selection de six produits, tous existants en base (code, slug, format et
 * fourchette recopies de `catalog-data.json`).
 *
 * Cinq d'entre eux sont les SEULS du catalogue a porter une fourchette de prix
 * (5 sur 37). Le sixieme, SNF-002, n'en a pas : il est la volontairement, pour
 * que la grille montre les deux etats. Une maquette qui n'affiche que le cas
 * favorable ment sur ce que verra la cliente.
 *
 * ATTENTION, ces montants sont une fourchette d'AFFICHAGE. Le prix de vente
 * (`price`) reste vide sur 37 produits et 158 declinaisons : rien n'est
 * commandable aujourd'hui, quelle que soit la qualite du code.
 */
type EntreeCatalogue = {
  code: string
  slug: string
  nom: string
  format: string
  gamme: string
  prix: Prix
  hue: number
  image: string
  /** Identifiants reels, indispensables au `POST /orders`. */
  productId: number
  variantId: number
  /** Nom de la declinaison, affiche dans le panier et fige dans la commande. */
  variante: string
}

/**
 * ---------------------------------------------------------------------------
 * TROIS ARTICLES ACHETABLES, POUR LE TEST DE PAIEMENT
 * ---------------------------------------------------------------------------
 * Les trois premieres entrees portent les photos reelles fournies par Sandy
 * Beauty (`public/produits/gamme-*.webp`) et un prix de vente. Ce sont elles,
 * et elles seules, dont le bouton n'est pas grise.
 *
 * Chacune vise un produit ET une declinaison qui existent vraiment en base :
 * sans `product_variant_id` valide, `POST /orders` repond 422, car les 37
 * produits ont tous des declinaisons.
 *
 *   photo 1  Sandy Limon      -> Gel Douche    product 29 / variant 131
 *   photo 2  Sandy Kete-Kete  -> Savon Corps   product 34 / variant 155
 *   photo 3  Sandy Carotone   -> Creme Facial  product 25 / variant 110
 *
 * Trois produits differents et trois prix differents, volontairement : un
 * panier a trois lignes de montants distincts eprouve le calcul du total bien
 * mieux que trois fois le meme article.
 *
 * ⚠️ LES PRIX SONT DES VALEURS DE TEST. La base n'en contient aucun. Pour que
 * le parcours aille jusqu'au bout, il faut les poser aussi cote API, sinon
 * `POST /orders` refusera l'article en 422 "sans prix de vente" APRES que la
 * cliente a saisi son adresse. Voir `PAIEMENT.md`, section "Rendre les trois
 * articles commandables en local".
 *
 * ⚠️ Les photos montrent la GAMME complete (gel, creme, savon, brume), pas
 * l'article seul. A remplacer par un plan produit quand il existera.
 */
const PRIX_TEST = true

const prixTest = (montant: number): Prix => ({
  min: montant,
  max: montant,
  current: PRIX_TEST ? montant : null,
  currency: 'FCFA',
})

const SELECTION_BASE: EntreeCatalogue[] = [
  {
    code: 'SNC-001',
    slug: 'gel-douche-sandy-natur',
    nom: 'Gel de Ducha Sandy Limon',
    format: 'Flacon PETG 250 ml, pieles grasas',
    gamme: 'Sandy Natur',
    prix: prixTest(8000),
    hue: 65,
    image: '/produits/gamme-1.webp',
    productId: 29,
    variantId: 131,
    variante: 'Sandy Limon',
  },
  {
    code: 'SNJ-001',
    slug: 'savon-corps-sandy-natur',
    nom: 'Jabon Corporal Sandy Kete-Kete',
    format: 'Papier kraft 150 g, pieles danadas',
    gamme: 'Sandy Natur',
    prix: prixTest(3500),
    hue: 90,
    image: '/produits/gamme-2.webp',
    productId: 34,
    variantId: 155,
    variante: 'Sandy Kete-Kete',
  },
  {
    code: 'SNF-002',
    slug: 'creme-facial-sandy-natur',
    nom: 'Crema Facial Sandy Carotone',
    format: 'Pot PETG 50 ml, pieles normales',
    gamme: 'Sandy Natur',
    prix: prixTest(12000),
    hue: 30,
    image: '/produits/gamme-3.webp',
    productId: 25,
    variantId: 110,
    variante: 'Sandy Carotone',
  },

  /* ---- Les suivantes gardent leurs mocks et restent non commandables. ----
   * Elles ne sont pas la pour faire du volume : elles montrent l'etat REEL du
   * catalogue, ou 32 produits sur 37 n'ont meme pas de fourchette. Une grille
   * qui n'afficherait que les trois articles finis mentirait sur ce qui reste
   * a saisir. */
  {
    code: 'BEF-002',
    slug: 'creme-facial-bella-ecuatoguineana',
    nom: 'Creme Facial',
    format: 'Pot en verre emeraude 50 ml',
    gamme: 'Bella Ecuatoguineana',
    prix: { min: 25000, max: 30000, current: null, currency: 'FCFA' },
    hue: 25,
    image: provisoire('photo-1620916566398-39f1143ab7be', 900),
    productId: 2,
    variantId: 8,
    variante: 'Sandy Carotone',
  },
  {
    code: 'BEE-004',
    slug: 'fragrance-parfum',
    nom: 'Fragrance / Parfum',
    format: 'Flacon en verre emeraude 50 ml',
    gamme: 'Bella Ecuatoguineana',
    prix: { min: 30000, max: 40000, current: null, currency: 'FCFA' },
    hue: 300,
    image: provisoire('photo-1527201987695-67c06571957e', 900),
    productId: 22,
    variantId: 101,
    variante: 'Sandy Limon',
  },
  {
    code: 'BEE-003',
    slug: 'creme-mains',
    nom: 'Creme Mains',
    format: 'Tube flexible 75 ml',
    gamme: 'Bella Ecuatoguineana',
    prix: { min: 7000, max: 9000, current: null, currency: 'FCFA' },
    hue: 90,
    image: provisoire('photo-1571781926291-c477ebfd024b', 900),
    productId: 21,
    variantId: 96,
    variante: 'Sandy Aloe+',
  },
]

/**
 * Carte de selection, enrichie de ce dont la page a besoin pour construire son
 * bouton d'achat. Ces champs ne descendent PAS dans le template : ils servent
 * a la page, qui rend l'action elle-meme.
 */
export type CarteSelection = ProjectTemplate & {
  slug: string
  productId: number
  variantId: number
  variante: string
  prixUnitaire: number | null
  imageUrl: string
  /**
   * Reflet de `orderable` cote API. Recalculer la regle ici serait une faute :
   * la copie finirait par diverger et un bouton s'activerait sur un article
   * que le serveur refuse. On se contente de lire `price.current`, qui est
   * exactement ce dont l'API se sert.
   */
  achetable: boolean
}

export const SELECCION: CarteSelection[] = SELECTION_BASE.map((entree) => ({
  title: entree.nom,
  tag: entree.gamme,
  hue: entree.hue,
  image: entree.image,
  // PAS de `href` : la route `/producto/:slug` n'existe pas encore, et un lien
  // vers une page absente est pire qu'aucun lien. Le template rend alors la
  // carte en <div>, donc le clic ne fait plus remonter la page. Des que la
  // fiche produit existe, remettre `href: \`/producto/${entree.slug}\``.
  meta: [entree.format, formaterFourchette(entree.prix) ?? 'Precio a consultar'].join(' · '),
  slug: entree.slug,
  productId: entree.productId,
  variantId: entree.variantId,
  variante: entree.variante,
  prixUnitaire: entree.prix.current,
  imageUrl: entree.image,
  achetable: entree.prix.current !== null,
}))

/*
 * Les deux gammes, plus la cabine. `positioning` et `packaging` sont recopies
 * de la table `collections`. C'est la seule segmentation de l'offre : ne jamais
 * en inventer une troisieme.
 */
export const GAMAS: ServiceTemplate[] = [
  {
    title: 'Bella Ecuatoguineana',
    body: 'Lujo, exclusividad y alta eficacia. Formulas patentadas con ingredientes autoctonos de Guinea Ecuatorial. Vidrio esmeralda y acabados dorados. Seis familias, veinte productos.',
  },
  {
    title: 'Sandy Natur',
    body: 'El cuidado diario, natural y eficaz. Ingredientes tradicionales para una rutina accesible. PETG reciclable con detalles dorados. Cuatro familias, diecisiete productos.',
  },
  {
    title: 'Cabina Malabo',
    body: 'Masajes con los aceites de la casa. Buena Esperanza 1 R15, de lunes a sabado de 9:00 a 19:00, solo con cita previa.',
  },
]

/*
 * Faits verifiables de la maison, tires de la maquette de marque. Chacun
 * correspond a une etape reelle de l'entreprise, pas a une promesse.
 */
export const CASA: InsightTemplate[] = [
  // Sans `href` : ce sont des faits, pas des articles. Ils pointaient vers leur
  // PROPRE section, donc cliquer dessus ne faisait que sauter sur place.
  { date: 'Ago 26', title: 'Primer obrador certificado ISO 22716 en Malabo' },
  { date: 'Jul 26', title: 'Registro OAPI y quince formulas Sandy Natur' },
  { date: 'Jun 26', title: 'Finca piloto de media hectarea, moringa y coco' },
]

/*
 * ---------------------------------------------------------------------------
 * COORDONNEES REELLES, table `company_info` de `db/catalog-data.json`.
 * ---------------------------------------------------------------------------
 * A brancher sur `GET /company-info` des que le client API existe, pour que la
 * cliente puisse les modifier depuis l'administration sans redeploiement.
 *
 * Une seule hypothese a confirmer avec Cephas : `phone_2` (+240 555 971 269)
 * est utilise comme numero WhatsApp, parce que le prefixe 555 est un mobile en
 * Guinee Equatoriale alors que 222 est generalement fixe. Si c'est l'inverse,
 * seule la ligne `socials` change.
 *
 * `tagline_es` et `copyright_es` valent `null` en base : les deux mentions
 * s'affichent donc en francais, exactement comme le fera l'API.
 */
export const PIE: FooterTemplate = {
  contactLabel: 'Hablemos',
  tagline:
    'Avec la cosmetique verte de Sandy Beauty, laissez-vous dorloter et soigner par Mere Nature',
  email: 'info@sandybeautyeg.com',
  phone: '+240 222 146 938',
  address: ['Buena Esperanza 1 R15', 'Malabo, Bioko Norte', 'Guinea Ecuatorial'],
  socials: [
    { label: 'WhatsApp', href: 'https://wa.me/240555971269' },
    { label: 'sandybeautyeg.com', href: 'https://www.sandybeautyeg.com' },
  ],
  legal: ['Aviso legal', 'Privacidad', 'Envios y devoluciones'],
  copyright:
    '© 2026 Sandy Beauty S.L. Biocosmetique equatoguineenne - Tous droits reserves',
}
