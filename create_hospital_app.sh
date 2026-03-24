#!/bin/bash

# Script de cr√©ation de la structure du projet Hospital App
# Ex√©cuter avec : chmod +x create_hospital_app.sh && ./create_hospital_app.sh

echo "Ì∫Ä Cr√©ation de la structure Hospital App..."

# Cr√©ation du dossier principal
mkdir -p hospital_app

# Navigation dans le dossier
cd hospital_app

# Cr√©ation des dossiers
echo "Ì≥Å Cr√©ation des dossiers..."
mkdir -p config
mkdir -p includes
mkdir -p modules/accueil
mkdir -p modules/caisse
mkdir -p modules/infirmier
mkdir -p modules/medecin
mkdir -p assets/css
mkdir -p exports

# Cr√©ation des fichiers vides
echo "Ì≥Ñ Cr√©ation des fichiers..."

# Fichiers √† la racine
touch index.php
touch login.php
touch logout.php
touch dashboard.php
touch database.sql

# Dossier config
touch config/database.php

# Dossier includes
touch includes/header.php
touch includes/footer.php
touch includes/auth.php

# Dossier modules/accueil
touch modules/accueil/index.php
touch modules/accueil/creer_patient.php
touch modules/accueil/generer_bon.php

# Dossier modules/caisse
touch modules/caisse/index.php
touch modules/caisse/valider_paiement.php
touch modules/caisse/rechercher.php

# Dossier modules/infirmier
touch modules/infirmier/index.php
touch modules/infirmier/constantes.php
touch modules/infirmier/protocoles.php

# Dossier modules/medecin
touch modules/medecin/index.php
touch modules/medecin/consultation.php
touch modules/medecin/ordonnance.php
touch modules/medecin/fiche_consultation.php

# Dossier assets/css
touch assets/css/style.css

echo "‚úÖ Structure cr√©√©e avec succ√®s !"
echo ""
echo "Ì≥Å Arborescence g√©n√©r√©e :"
tree . 2>/dev/null || ls -R

echo ""
echo "Ì≥ç Emplacement : $(pwd)"
echo ""
echo "Prochaines √©tapes :"
echo "1. cd hospital_app"
echo "2. Remplir les fichiers avec ton code"
echo "3. Importer database.sql dans MySQL"
echo "4. Configurer config/database.php"
