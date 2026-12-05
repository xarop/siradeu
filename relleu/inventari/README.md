# Inventari Sira10 · Gestió de traspàs (`/relleu/inventari/`)

Aplicació PHP per gestionar l'inventari de béns del local Sira10 i calcular el valor del traspàs.
Inspirada en el look and feel de `relleu/index.html`.

---

## 📋 Estructura de fitxers

```
relleu/inventari/
├── index.php                      # Aplicació PHP (índex del directori)
├── README.md                      # Aquesta documentació
├── data/                          # Directori d'emmagatzematge
│   └── inventari.json             # Dades dels ítems
├── fotos/                         # Fotografies dels ítems (31 imatges; 7 pendents d'identificar)
│   └── ...
└── fotos/uploads/                 # Fotos pujades per l'usuari (es crea automàticament)
```

---

## 🚀 Com accedir

Amb aquest nom de fitxer (`index.php`), es pot accedir directament al directori:

```
https://siradeu.com/relleu/inventari/
```

El servidor web executarà `index.php` automàticament com a índex.

---

## 📦 Requisits del servidor

- **PHP 7.4 o superior**
- Permisos d'escriptura als directoris:
  - `data/` (per desar `inventari.json`)
  - `fotos/uploads/` (per desar fotos pujades per l'usuari)

No cal base de dades: les dades s'emmagatzemen en un fitxer JSON.

---

## ⚙️ Funcionalitats

| Funcionalitat | Descripció |
|---------------|------------|
| **Llistat d'ítems** | Targetes amb foto, categoria, estat i preu estimat de segona mà |
| **Disponible / No disponible** | El distintiu sobre la foto és el botó per canviar l'estat (AJAX, sense recàrrega); només els disponibles compten al total |
| **Afegir ítem** | Formulari amb nom, categoria, estat, valor de reposició orientatiu, estat de conservació, descripció i foto |
| **Editar ítem** | Icona discreta a la cantonada inferior dreta de la foto |
| **Preu de segona mà** | Càlcul automàtic segons l'estat de conservació |
| **Valor total del traspàs** | Suma només els ítems disponibles; els no disponibles es mantenen a la llista i queden fora del total |
| **Filtres** | Categoria i estat s'apliquen en canviar-los; la cerca per nom o descripció s'aplica amb el botó «Filtrar» |
| **Accés ràpid** | Accions per afegir un ítem, anar als filtres i veure l'inventari |
| **Lightbox** | Ampliació de fotografies dels ítems |
| **Impressió** | Botó «Imprimir inventari (PDF)» amb una versió optimitzada per imprimir en A4 |
| **Importació de fotos** | Les fotos noves desades directament a `fotos/` entren com a pendents d'identificar, sense assignar-los un preu inventat |

Els ítems no s'esborren: marca'ls com a **No disponible** per conservar-los a la llista i excloure'ls del total.
El formulari d'alta és plegable i apareix abans dels filtres; en prémer «Afegir nou ítem» s'obre automàticament.

---

## 🧮 Calculadora de preu de segona mà

El preu suggerit es calcula sobre el valor de reposició equivalent aproximat segons l'estat de conservació:

| Estat de conservació | Factor aplicat | Exemple (valor nou equivalent aprox. 1.000 €) |
|----------------------|---------------|----------------------------------|
| Excel·lent | ≈ 70 % | 700 € |
| Bo | ≈ 50 % | 500 € |
| Acceptable | ≈ 30 % | 300 € |
| Deteriorat | ≈ 15 % | 150 € |

El valor de reposició i el preu de segona mà són orientatius. Cal revisar marca, model, funcionament, accessoris i preus comparables abans de tancar el traspàs. Si el valor equivalent és 0, no es mostrarà preu de segona mà.

---

## 📁 Pujada de fotografies

- Hi ha 31 fotografies a `fotos/`: 24 de les fitxes inicials (les dues vistes de l'altaveu formen una sola fitxa) i 7 fotografies pendents d'identificar que s'importen automàticament en obrir l'inventari.
- En editar un ítem, cada foto nova (JPG, PNG, WEBP o GIF) s'afegeix a la seva galeria.
- Les fotos pujades es desen a `fotos/uploads/`.
- Si es deixa una foto nova directament a `fotos/`, apareixerà com a «Article per identificar», sense valoració, perquè es completi manualment.

---

## 🎨 Disseny

L'aplicació carrega el full d'estil compartit des de `../style.css` i utilitza la mateixa identitat visual que `relleu/index.html`:

- **Tipografia:** Nunito
- **Colors:** menta (`#56cca1`), salvia fosc (`#236e53`), gres/argila (`#b86b52`), fons calent (`#faf8f4`)
- **Disseny:** comparteix `relleu/style.css` amb la pàgina principal; el distintiu d'estat i la icona d'edició se situen sobre la foto
- **Responsive:** targetes en una columna en pantalles petites i graella en pantalles més amples

---

## 🛠️ Instal·lació pas a pas

1. Assegura't que el servidor té PHP 7.4+ habilitat.
2. Puja tot el directori `relleu/inventari/` al servidor.
3. Concedeix permisos d'escriptura a `data/` i `fotos/uploads/` (per exemple `chmod 755` o el que requereix el teu servidor).
4. Accedeix a `https://siradeu.com/relleu/inventari/` des del navegador.
5. Comença a afegir ítems utilitzant el formulari de la part superior de la pàgina.

---

## 📄 Exportació / Impressió

Fes clic al botó **«Imprimir inventari (PDF)»** per generar una versió A4 sense elements de navegació, formularis ni controls de les targetes. Es pot desar com a PDF des del diàleg d'impressió del navegador.

---

## 💾 Emmagatzematge

Totes les dades (ítems, categories, estats, preus, fotos associades) s'emmagatzemen a:

```
data/inventari.json
```

Aquest fitxer conté l'inventari inicial i s'actualitza quan s'afegeixen o editen ítems, se'n canvia la disponibilitat o s'importen fotos. Se'n recomana fer còpies de seguretat periòdiques.

---

## 🔗 Navegació

- Torna a la pàgina principal del relleu: `../index.html`
- Calculadora d'ingressos mensuals: `../calculadora/`
- Galeria de fotos del local: `https://siradeu.com/fotos/`
