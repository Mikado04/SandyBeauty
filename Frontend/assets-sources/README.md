# Sources des assets

Fichiers d'origine, **non servis au navigateur**. Ce dossier n'est ni construit
ni deploye : il existe pour pouvoir regenerer les assets optimises de
`public/` sans redemander les originaux.

| Source | Sert a produire |
|---|---|
| `marque/logo-original.png` | `public/marque/logo.webp` · `public/marque/badge.webp` · `public/favicon.png` |
| `produits/gamme-*-original.jpeg` | `public/produits/gamme-*.webp` |
| `polices/cigra-free/` | `public/fonts/cigra-400.woff2` |

---

## ⚠️ Licence de la police Cigra, a regler avant la mise en ligne

`polices/cigra-free/Agreement.txt` est sans ambiguite :

> 1. This font is **ONLY for PERSONAL USE. NO COMMERCIAL USE ALLOWED!**
> 2. You are required a license for **PROMOTIONAL or COMMERCIAL** use.
> 3. Using this font commercially **without permission** incurs an EXTENDED
>    LICENSE fee, **100 times the standard licence**.

Sandy Beauty S.L est une entreprise qui vend des produits : le site est un
usage commercial, exactement celui que cette licence interdit. Le nom interne
du fichier le confirme, `Cigra - FREE DEMO`.

**Deux issues, au choix de Cephas :**

1. **Acheter la licence.** <https://creativemarket.com/identitype.co/5593087-Cigra-Chic-Serif-Font>
   ou `identitypefoundry@gmail.com`. C'est la voie la plus simple : la version
   complete remplace le fichier, et rien ne change dans le code.
2. **Changer de police.** La famille d'affichage est declaree a un seul endroit,
   `src/index.css` (`--font-display`), avec un repli deja en place
   (`Didot`, `Times New Roman`, serif). Retirer le bloc `@font-face` suffit a
   basculer, sans toucher a un composant.

Tant que ce n'est pas regle, le site ne doit pas etre publie avec cette police.

---

## Regenerer les assets

### Logo

Le PNG d'origine est en mode PALETTE, donc **sans canal alpha** : son fond est
un aplat blanc. Pose tel quel sur la creme `#F5F1EB`, il dessine un rectangle
blanc autour du logo.

La transparence se propage **depuis les quatre coins**, jamais en filtrant tout
le blanc de l'image : le medaillon contient un anneau blanc entre ses deux
cercles, qu'un filtre global perforerait.

```python
from PIL import Image, ImageDraw
src = Image.open('marque/logo-original.png').convert('RGBA')
w, h = src.size
for coin in ((0, 0), (w - 1, 0), (0, h - 1), (w - 1, h - 1)):
    ImageDraw.floodfill(src, coin, (0, 0, 0, 0), thresh=40)

lockup = src.copy(); lockup.thumbnail((1520, 1520), Image.LANCZOS)
lockup.save('../public/marque/logo.webp', 'WEBP', quality=86, method=6)

badge = src.crop((0, 0, h, h)); badge.thumbnail((512, 512), Image.LANCZOS)
badge.save('../public/marque/badge.webp', 'WEBP', quality=88, method=6)
badge.resize((96, 96), Image.LANCZOS).save('../public/favicon.png', 'PNG', optimize=True)
```

Definition doublee par rapport a l'affichage (80 px et 64 px de haut) : c'est
ce qui garde le trace net sur ecran retina.

### Photos produit

```python
from PIL import Image
for i in (1, 2, 3):
    p = Image.open(f'produits/gamme-{i}-original.jpeg').convert('RGB')
    p.thumbnail((1000, 1000), Image.LANCZOS)
    p.save(f'../public/produits/gamme-{i}.webp', 'WEBP', quality=82, method=6)
```

1000 px et non 1040 : les cartes font environ 560 px de large sur un ecran de
1280, 1000 couvre deja le retina. Au-dela, on decode des pixels que personne ne
voit, et le decodage bloque le fil principal pendant le scroll.

### Police

Sous-ensemble latin plus accents espagnols et francais. La police ne sert
qu'aux grands titres : garder les 355 signes du fichier source serait payer
pour des glyphes que le site n'ecrira jamais.

```python
from fontTools.ttLib import TTFont
from fontTools.subset import Subsetter, Options

GARDES = ([chr(c) for c in range(0x20, 0x7F)]
          + list('ñÑáéíóúÁÉÍÓÚüÜ¿¡àâçèêëîïôùûÿÀÂÇÈÊËÎÏÔÙÛŸœŒ')
          + list('«»""\'\'–—…€£·°%'))

t = TTFont('polices/cigra-free/Cigra Free Demo.otf')
opts = Options(); opts.layout_features = ['*']; opts.desubroutinize = True
opts.name_IDs = ['*']
s = Subsetter(options=opts); s.populate(text=''.join(GARDES)); s.subset(t)
t.flavor = 'woff2'
t.save('../public/fonts/cigra-400.woff2')
```

43,6 ko en `.otf` devient **16,7 ko en woff2** pour 150 caracteres.

> ⚠️ **Cigra n'a qu'une seule graisse, 400.** Pas de gras, pas d'italique, pas
> d'axe variable (verifie avec fontTools). Lui demander 600 ou 700 pousse le
> navigateur a synthetiser le gras en epaississant le trace : sur un didone a
> fort contraste, les delies bavent. Toute regle qui pose `font-display` pose
> donc `font-weight: 400`.

> ⚠️ **Plancher de lisibilite : 24 px.** En dessous, les delies s'effacent.
> Verifie sur specimen, pas suppose.
