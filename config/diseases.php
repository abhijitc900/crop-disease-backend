<?php

/*
|--------------------------------------------------------------------------
| Disease knowledge base
|--------------------------------------------------------------------------
|
| English source content for every class in classes.json. Treatment text is
| educational guidance, not a prescription. Always follow the product label
| and local agricultural extension advice.
|
| Sources are general extension / IPM references so links stay stable.
|
*/

return [

    'Apple___Apple_scab' => [
        'crop' => 'Apple',
        'disease' => 'Apple Scab',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Olive-green to black velvety spots on leaves, often near veins.',
            'Scabby, cracked lesions on fruit; severe infections cause leaf drop.',
        ],
        'favourable' => ['Cool, wet spring weather; prolonged leaf wetness.'],
        'organic' => [
            'Remove and destroy fallen leaves; prune to improve airflow.',
            'Apply sulphur or copper-based products according to the label at green-tip and pre-bloom stages.',
        ],
        'chemical' => [
            'Use a locally registered scab fungicide (for example a demethylation inhibitor or strobilurin) in a labelled rotation.',
            'Do not rely on one active ingredient every season; follow resistance-management guidance.',
        ],
        'prevention' => [
            'Plant scab-resistant varieties where available.',
            'Keep the orchard floor clean and avoid overhead irrigation.',
        ],
        'sources' => ['https://ipm.ucanr.edu/agriculture/apple/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Apple___Black_rot' => [
        'crop' => 'Apple',
        'disease' => 'Black Rot',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Purple-brown leaf spots that enlarge into irregular brown lesions.',
            'Fruit develops brown rot with concentric rings and black pycnidia.',
        ],
        'favourable' => ['Warm, humid weather; wounded fruit and old infected wood.'],
        'organic' => [
            'Prune out cankers and mummified fruit; remove dead wood.',
            'Use copper sprays during the dormant season where locally recommended.',
        ],
        'chemical' => [
            'Apply a labelled protectant fungicide from bloom onward in wet weather.',
            'Rotate active ingredients and observe pre-harvest intervals.',
        ],
        'prevention' => [
            'Keep trees vigorous but avoid excessive nitrogen.',
            'Remove nearby wild or abandoned apple trees that harbour inoculum.',
        ],
        'sources' => ['https://ipm.ucanr.edu/agriculture/apple/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Apple___Cedar_apple_rust' => [
        'crop' => 'Apple',
        'disease' => 'Cedar Apple Rust',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Bright yellow-orange spots on upper leaf surfaces.',
            'Orange gelatinous galls on nearby juniper/cedar hosts in spring.',
        ],
        'favourable' => ['Wet spring weather and the presence of juniper/cedar hosts.'],
        'organic' => [
            'Remove nearby juniper/cedar hosts where practical.',
            'Apply sulphur at labelled intervals during wet spring weather.',
        ],
        'chemical' => [
            'Use a labelled rust fungicide from pink bud to early fruit set.',
            'Follow the label for repeat intervals and pre-harvest limits.',
        ],
        'prevention' => [
            'Choose resistant apple varieties.',
            'Improve airflow and avoid planting apples next to heavy juniper stands.',
        ],
        'sources' => ['https://ipm.ucanr.edu/agriculture/apple/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Apple___healthy' => [
        'crop' => 'Apple',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => [
            'Continue routine scouting for spots, cankers and insect damage.',
            'Keep the orchard floor clean and maintain balanced nutrition.',
        ],
        'sources' => ['https://ipm.ucanr.edu/agriculture/apple/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Blueberry___healthy' => [
        'crop' => 'Blueberry',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => ['Monitor for leaf spots and fruit rots during wet periods.', 'Maintain soil pH and mulch to keep plants vigorous.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/blueberry/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Cherry_(including_sour)___Powdery_mildew' => [
        'crop' => 'Cherry',
        'disease' => 'Powdery Mildew',
        'pathogen' => 'fungal',
        'symptoms' => [
            'White powdery patches on young leaves and shoot tips.',
            'Leaves may curl, distort and drop in severe cases.',
        ],
        'favourable' => ['Warm days, cool nights and high humidity without free water.'],
        'organic' => [
            'Prune to improve airflow and remove heavily infected shoots.',
            'Use sulphur or potassium bicarbonate products according to the label.',
        ],
        'chemical' => [
            'Apply a labelled powdery-mildew fungicide at the first sign and repeat per label.',
            'Rotate modes of action to slow resistance.',
        ],
        'prevention' => ['Avoid excessive nitrogen.', 'Keep the canopy open and avoid dense planting.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/cherry/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Cherry_(including_sour)___healthy' => [
        'crop' => 'Cherry',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => ['Scout for powdery mildew and brown rot during humid weather.', 'Prune dead wood and keep fruit off the ground.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/cherry/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Corn_(maize)___Cercospora_leaf_spot Gray_leaf_spot' => [
        'crop' => 'Corn (maize)',
        'disease' => 'Cercospora Leaf Spot / Gray Leaf Spot',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Long, narrow rectangular grey-to-brown lesions between veins.',
            'Lesions can merge and blight large areas of the leaf.',
        ],
        'favourable' => ['Warm, humid weather and continuous corn cropping.'],
        'organic' => [
            'Rotate away from corn and incorporate residue after harvest.',
            'Choose tolerant hybrids and avoid excessive plant density.',
        ],
        'chemical' => [
            'Use a labelled foliar fungicide when disease pressure is high and weather favours spread.',
            'Follow local resistance-management and pre-harvest guidance.',
        ],
        'prevention' => ['Rotate crops and manage residue.', 'Plant resistant or tolerant hybrids where available.'],
        'sources' => ['https://cropprotectionnetwork.org/', 'https://ipm.ucanr.edu/agriculture/corn/'],
    ],

    'Corn_(maize)___Common_rust_' => [
        'crop' => 'Corn (maize)',
        'disease' => 'Common Rust',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Small reddish-brown pustules scattered on both leaf surfaces.',
            'Pustules rupture and release powdery spores.',
        ],
        'favourable' => ['Cool, moist weather followed by warm, humid conditions.'],
        'organic' => [
            'Plant resistant hybrids; avoid late planting where rust pressure is high.',
            'Improve airflow and avoid excess nitrogen.',
        ],
        'chemical' => [
            'Foliar fungicides are usually only economic on susceptible hybrids under high pressure.',
            'Use labelled products and observe pre-harvest intervals.',
        ],
        'prevention' => ['Use resistant hybrids.', 'Monitor fields during cool, wet periods.'],
        'sources' => ['https://cropprotectionnetwork.org/', 'https://ipm.ucanr.edu/agriculture/corn/'],
    ],

    'Corn_(maize)___Northern_Leaf_Blight' => [
        'crop' => 'Corn (maize)',
        'disease' => 'Northern Leaf Blight',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Long, cigar-shaped grey-green to tan lesions on leaves.',
            'Severe blight reduces photosynthesis and yield.',
        ],
        'favourable' => ['Moderate temperatures and long periods of leaf wetness.'],
        'organic' => [
            'Rotate crops and bury or remove infected residue.',
            'Plant tolerant hybrids and avoid excessive density.',
        ],
        'chemical' => [
            'Apply a labelled fungicide when lesions appear on upper leaves and weather remains favourable.',
            'Rotate active ingredients and follow the label.',
        ],
        'prevention' => ['Rotate with non-host crops.', 'Choose hybrids with good blight tolerance.'],
        'sources' => ['https://cropprotectionnetwork.org/', 'https://ipm.ucanr.edu/agriculture/corn/'],
    ],

    'Corn_(maize)___healthy' => [
        'crop' => 'Corn (maize)',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => ['Scout for leaf spots and rust during humid weather.', 'Rotate crops and manage residue.'],
        'sources' => ['https://cropprotectionnetwork.org/', 'https://ipm.ucanr.edu/agriculture/corn/'],
    ],

    'Grape___Black_rot' => [
        'crop' => 'Grape',
        'disease' => 'Black Rot',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Small tan leaf spots with dark borders.',
            'Berries turn brown, shrivel and become black mummies.',
        ],
        'favourable' => ['Warm, wet weather from bloom through fruit development.'],
        'organic' => [
            'Remove mummified berries and infected canes; keep the canopy open.',
            'Use copper or sulphur products on a labelled schedule.',
        ],
        'chemical' => [
            'Apply labelled protectant fungicides from early bloom through bunch closure.',
            'Rotate modes of action and respect pre-harvest intervals.',
        ],
        'prevention' => ['Remove overwintering mummies.', 'Improve airflow and avoid overhead irrigation.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/grape/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Grape___Esca_(Black_Measles)' => [
        'crop' => 'Grape',
        'disease' => 'Esca (Black Measles)',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Interveinal yellowing or browning that expands across the leaf.',
            'Dark streaking in wood; berries may show dark spots and shrivel.',
        ],
        'favourable' => ['Older vines, pruning wounds and warm, dry conditions after infection.'],
        'organic' => [
            'Remove severely affected vines and dead wood.',
            'Protect pruning wounds and avoid pruning in wet weather.',
        ],
        'chemical' => [
            'There is no reliable curative spray; focus on wound protection and vine removal.',
            'Consult a local viticulture adviser before using any product.',
        ],
        'prevention' => ['Use clean planting material.', 'Prune late and protect large wounds.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/grape/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Grape___Leaf_blight_(Isariopsis_Leaf_Spot)' => [
        'crop' => 'Grape',
        'disease' => 'Leaf Blight (Isariopsis Leaf Spot)',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Angular brown spots that coalesce into large blighted areas.',
            'Premature leaf drop can weaken the vine.',
        ],
        'favourable' => ['Warm, humid weather and dense canopies.'],
        'organic' => [
            'Remove infected leaves and improve canopy airflow.',
            'Use copper-based products according to the label.',
        ],
        'chemical' => [
            'Apply a labelled leaf-spot fungicide when symptoms first appear.',
            'Rotate active ingredients and follow pre-harvest intervals.',
        ],
        'prevention' => ['Train vines for airflow.', 'Avoid overhead irrigation and excessive nitrogen.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/grape/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Grape___healthy' => [
        'crop' => 'Grape',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => ['Scout for leaf spots and fruit rots during wet weather.', 'Keep the canopy open and remove mummified fruit.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/grape/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Orange___Haunglongbing_(Citrus_greening)' => [
        'crop' => 'Orange',
        'disease' => 'Huanglongbing (Citrus Greening)',
        'pathogen' => 'bacterial',
        'symptoms' => [
            'Blotchy, asymmetrical yellowing of leaves.',
            'Small, lopsided, bitter fruit; twig dieback.',
        ],
        'favourable' => ['Presence of the Asian citrus psyllid vector and infected planting material.'],
        'organic' => [
            'Remove and destroy infected trees; there is no reliable cure.',
            'Control the psyllid vector with approved integrated pest management.',
        ],
        'chemical' => [
            'No curative pesticide exists; vector control and removal of infected trees are the main tools.',
            'Follow local quarantine and regulatory instructions.',
        ],
        'prevention' => ['Use certified disease-free nursery stock.', 'Report suspected cases to the local agriculture authority.'],
        'sources' => ['https://www.aphis.usda.gov/plant-pests-diseases/citrus-greening', 'https://ipm.ucanr.edu/agriculture/citrus/'],
    ],

    'Peach___Bacterial_spot' => [
        'crop' => 'Peach',
        'disease' => 'Bacterial Spot',
        'pathogen' => 'bacterial',
        'symptoms' => [
            'Small dark angular spots on leaves, often with yellow halos.',
            'Fruit develops dark, sunken spots and may crack.',
        ],
        'favourable' => ['Warm, wet weather; wind-driven rain and wounded tissue.'],
        'organic' => [
            'Prune to improve airflow and avoid overhead irrigation.',
            'Copper sprays can help suppress spread where locally registered.',
        ],
        'chemical' => [
            'Bacterial diseases are difficult to cure; use labelled copper or antibiotic products only where permitted.',
            'Follow resistance-management and residue rules.',
        ],
        'prevention' => ['Plant resistant varieties.', 'Avoid working in wet orchards; sanitise tools.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/peach/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Peach___healthy' => [
        'crop' => 'Peach',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => ['Scout for bacterial spot and brown rot during wet weather.', 'Prune for airflow and remove mummified fruit.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/peach/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Pepper,_bell___Bacterial_spot' => [
        'crop' => 'Bell Pepper',
        'disease' => 'Bacterial Spot',
        'pathogen' => 'bacterial',
        'symptoms' => [
            'Small water-soaked spots that turn brown with yellow halos.',
            'Leaves may drop; fruit develops raised or scabby spots.',
        ],
        'favourable' => ['Warm, humid weather and splashing rain or irrigation.'],
        'organic' => [
            'Use clean seed and transplants; rotate away from peppers and tomatoes.',
            'Apply copper-based products according to the label to slow spread.',
        ],
        'chemical' => [
            'Copper products are protective, not curative; apply on a labelled schedule.',
            'Avoid unnecessary antibiotics and follow local regulations.',
        ],
        'prevention' => ['Use certified disease-free seed.', 'Avoid overhead irrigation and working in wet fields.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/peppers/', 'https://extension.psu.edu/vegetable-diseases'],
    ],

    'Pepper,_bell___healthy' => [
        'crop' => 'Bell Pepper',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => ['Rotate crops and scout for bacterial spot after rain.', 'Keep foliage dry and sanitise tools.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/peppers/', 'https://extension.psu.edu/vegetable-diseases'],
    ],

    'Potato___Early_blight' => [
        'crop' => 'Potato',
        'disease' => 'Early Blight',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Dark brown spots with concentric rings on older leaves.',
            'Yellowing around lesions; severe defoliation reduces yield.',
        ],
        'favourable' => ['Warm, humid weather with alternating wet and dry periods.'],
        'organic' => [
            'Rotate crops and remove infected residue.',
            'Use copper or biofungicide products on a labelled preventive schedule.',
        ],
        'chemical' => [
            'Apply a labelled protectant fungicide when symptoms appear and weather favours disease.',
            'Rotate active ingredients and respect pre-harvest intervals.',
        ],
        'prevention' => ['Use certified seed potatoes.', 'Maintain balanced nutrition and avoid prolonged leaf wetness.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/potato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Potato___Late_blight' => [
        'crop' => 'Potato',
        'disease' => 'Late Blight',
        'pathogen' => 'oomycete',
        'symptoms' => [
            'Water-soaked, grey-green lesions that spread rapidly.',
            'White fuzzy growth on leaf undersides in humid weather; tubers rot.',
        ],
        'favourable' => ['Cool, wet weather with high humidity and long leaf wetness.'],
        'organic' => [
            'Remove and destroy infected plants immediately; do not compost them.',
            'Use copper-based products preventively where locally permitted.',
        ],
        'chemical' => [
            'Late blight can destroy a crop quickly; use a labelled late-blight fungicide programme.',
            'Follow local alerts and resistance-management guidance.',
        ],
        'prevention' => ['Use certified seed and resistant varieties.', 'Avoid overhead irrigation and dense planting.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/potato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Potato___healthy' => [
        'crop' => 'Potato',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => ['Scout for blight during cool, wet weather.', 'Use certified seed and rotate crops.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/potato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Raspberry___healthy' => [
        'crop' => 'Raspberry',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => ['Prune old canes and improve airflow.', 'Scout for leaf spots and fruit rots during wet weather.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/raspberry/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Soybean___healthy' => [
        'crop' => 'Soybean',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => ['Rotate crops and scout for leaf spots.', 'Use certified seed and balanced nutrition.'],
        'sources' => ['https://cropprotectionnetwork.org/', 'https://ipm.ucanr.edu/agriculture/soybean/'],
    ],

    'Squash___Powdery_mildew' => [
        'crop' => 'Squash',
        'disease' => 'Powdery Mildew',
        'pathogen' => 'fungal',
        'symptoms' => [
            'White powdery patches on leaves and stems.',
            'Leaves yellow, dry and die prematurely in severe cases.',
        ],
        'favourable' => ['Warm days, cool nights and high humidity without free water.'],
        'organic' => [
            'Improve airflow and avoid overcrowding.',
            'Use sulphur, potassium bicarbonate or biofungicides according to the label.',
        ],
        'chemical' => [
            'Apply a labelled powdery-mildew fungicide at first sign and repeat per label.',
            'Rotate modes of action to slow resistance.',
        ],
        'prevention' => ['Plant resistant varieties.', 'Avoid excessive nitrogen and overhead irrigation.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/cucurbits/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Strawberry___Leaf_scorch' => [
        'crop' => 'Strawberry',
        'disease' => 'Leaf Scorch',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Small purple spots that enlarge and turn brown.',
            'Leaves look scorched and may die; yield declines.',
        ],
        'favourable' => ['Warm, humid weather and dense plantings.'],
        'organic' => [
            'Remove old infected leaves and improve airflow.',
            'Use copper or biofungicide products on a labelled schedule.',
        ],
        'chemical' => [
            'Apply a labelled leaf-spot fungicide from early growth in wet weather.',
            'Rotate active ingredients and follow pre-harvest intervals.',
        ],
        'prevention' => ['Use clean transplants.', 'Avoid overhead irrigation and overcrowding.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/strawberry/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Strawberry___healthy' => [
        'crop' => 'Strawberry',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => ['Scout for leaf spots and fruit rots.', 'Keep beds open and avoid overhead irrigation.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/strawberry/', 'https://extension.psu.edu/pests-and-diseases'],
    ],

    'Tomato___Bacterial_spot' => [
        'crop' => 'Tomato',
        'disease' => 'Bacterial Spot',
        'pathogen' => 'bacterial',
        'symptoms' => [
            'Small dark water-soaked spots on leaves with yellow halos.',
            'Fruit develops small raised or sunken spots.',
        ],
        'favourable' => ['Warm, humid weather and splashing rain or irrigation.'],
        'organic' => [
            'Use clean seed and transplants; rotate away from tomatoes and peppers.',
            'Apply copper-based products according to the label to slow spread.',
        ],
        'chemical' => [
            'Copper products are protective; apply on a labelled schedule.',
            'Avoid unnecessary antibiotics and follow local regulations.',
        ],
        'prevention' => ['Use certified disease-free seed.', 'Avoid overhead irrigation and working in wet fields.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/tomato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Tomato___Early_blight' => [
        'crop' => 'Tomato',
        'disease' => 'Early Blight',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Dark brown spots with concentric rings on older leaves.',
            'Yellowing around lesions; lower leaves drop first.',
        ],
        'favourable' => ['Warm, humid weather with alternating wet and dry periods.'],
        'organic' => [
            'Remove infected lower leaves and mulch to reduce splash.',
            'Use copper or biofungicide products on a labelled preventive schedule.',
        ],
        'chemical' => [
            'Apply a labelled protectant fungicide when symptoms appear and weather favours disease.',
            'Rotate active ingredients and respect pre-harvest intervals.',
        ],
        'prevention' => ['Rotate crops and stake plants for airflow.', 'Avoid overhead irrigation and prolonged leaf wetness.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/tomato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Tomato___Late_blight' => [
        'crop' => 'Tomato',
        'disease' => 'Late Blight',
        'pathogen' => 'oomycete',
        'symptoms' => [
            'Water-soaked grey-green lesions that spread rapidly.',
            'White fuzzy growth on leaf undersides in humid weather; fruit rot.',
        ],
        'favourable' => ['Cool, wet weather with high humidity and long leaf wetness.'],
        'organic' => [
            'Remove and destroy infected plants immediately; do not compost them.',
            'Use copper-based products preventively where locally permitted.',
        ],
        'chemical' => [
            'Late blight can destroy a crop quickly; use a labelled late-blight fungicide programme.',
            'Follow local alerts and resistance-management guidance.',
        ],
        'prevention' => ['Use certified seed and resistant varieties.', 'Avoid overhead irrigation and dense planting.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/tomato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Tomato___Leaf_Mold' => [
        'crop' => 'Tomato',
        'disease' => 'Leaf Mold',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Pale yellow spots on upper leaves; olive-green mould on undersides.',
            'Leaves curl, wither and drop in humid conditions.',
        ],
        'favourable' => ['High humidity and poor airflow, especially in greenhouses.'],
        'organic' => [
            'Increase ventilation and reduce humidity; remove infected leaves.',
            'Use biofungicides or copper products on a labelled schedule.',
        ],
        'chemical' => [
            'Apply a labelled fungicide when symptoms first appear and conditions stay humid.',
            'Rotate modes of action and follow the label.',
        ],
        'prevention' => ['Keep foliage dry and space plants for airflow.', 'Use resistant varieties where available.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/tomato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Tomato___Septoria_leaf_spot' => [
        'crop' => 'Tomato',
        'disease' => 'Septoria Leaf Spot',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Small circular spots with grey centres and dark borders.',
            'Lower leaves turn yellow and drop; fruit is usually unaffected.',
        ],
        'favourable' => ['Warm, wet weather and splashing water.'],
        'organic' => [
            'Remove infected lower leaves and mulch to reduce splash.',
            'Use copper or biofungicide products on a labelled preventive schedule.',
        ],
        'chemical' => [
            'Apply a labelled protectant fungicide when symptoms appear.',
            'Rotate active ingredients and respect pre-harvest intervals.',
        ],
        'prevention' => ['Rotate crops and stake plants.', 'Avoid overhead irrigation and working with wet foliage.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/tomato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Tomato___Spider_mites Two-spotted_spider_mite' => [
        'crop' => 'Tomato',
        'disease' => 'Two-Spotted Spider Mite',
        'pathogen' => 'pest',
        'symptoms' => [
            'Fine stippling, yellowing and bronzing of leaves.',
            'Fine webbing on leaf undersides in heavy infestations.',
        ],
        'favourable' => ['Hot, dry weather and dusty conditions.'],
        'organic' => [
            'Spray leaf undersides with water and use insecticidal soap or neem oil per label.',
            'Encourage predatory mites and avoid broad-spectrum insecticides.',
        ],
        'chemical' => [
            'Use a labelled miticide only when thresholds are exceeded.',
            'Rotate modes of action to prevent resistance.',
        ],
        'prevention' => ['Keep plants well watered and reduce dust.', 'Monitor leaf undersides regularly.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/tomato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Tomato___Target_Spot' => [
        'crop' => 'Tomato',
        'disease' => 'Target Spot',
        'pathogen' => 'fungal',
        'symptoms' => [
            'Brown spots with concentric rings on leaves and fruit.',
            'Lesions can merge and cause defoliation.',
        ],
        'favourable' => ['Warm, humid weather and dense canopies.'],
        'organic' => [
            'Remove infected leaves and improve airflow.',
            'Use copper or biofungicide products on a labelled schedule.',
        ],
        'chemical' => [
            'Apply a labelled fungicide when symptoms appear and weather favours disease.',
            'Rotate active ingredients and follow pre-harvest intervals.',
        ],
        'prevention' => ['Stake and prune for airflow.', 'Avoid overhead irrigation and crop debris.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/tomato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Tomato___Tomato_Yellow_Leaf_Curl_Virus' => [
        'crop' => 'Tomato',
        'disease' => 'Tomato Yellow Leaf Curl Virus',
        'pathogen' => 'viral',
        'symptoms' => [
            'Upward curling and yellowing of leaf margins.',
            'Stunted growth and poor fruit set.',
        ],
        'favourable' => ['High whitefly populations and infected transplants.'],
        'organic' => [
            'Remove infected plants and control whiteflies with traps and approved products.',
            'Use reflective mulches and insect-proof nets where practical.',
        ],
        'chemical' => [
            'There is no cure for the virus; manage the whitefly vector with labelled products.',
            'Follow local resistance-management guidance.',
        ],
        'prevention' => ['Use resistant varieties and virus-free transplants.', 'Control weeds and whiteflies around the crop.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/tomato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Tomato___Tomato_mosaic_virus' => [
        'crop' => 'Tomato',
        'disease' => 'Tomato Mosaic Virus',
        'pathogen' => 'viral',
        'symptoms' => [
            'Mottled light and dark green patches on leaves.',
            'Leaf distortion, stunting and uneven fruit ripening.',
        ],
        'favourable' => ['Contaminated seed, tools, hands and tobacco products.'],
        'organic' => [
            'Remove infected plants; disinfect tools and hands frequently.',
            'Avoid smoking or handling tobacco near plants.',
        ],
        'chemical' => [
            'No chemical cure exists for the virus; focus on sanitation and resistant varieties.',
            'Control aphids and other mechanical vectors where relevant.',
        ],
        'prevention' => ['Use certified virus-free seed.', 'Disinfect tools and avoid working with wet plants.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/tomato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

    'Tomato___healthy' => [
        'crop' => 'Tomato',
        'disease' => 'Healthy',
        'pathogen' => 'healthy',
        'symptoms' => ['No disease pattern was detected in this image.'],
        'favourable' => [],
        'organic' => [],
        'chemical' => [],
        'prevention' => ['Scout for leaf spots and pests during humid weather.', 'Rotate crops and keep foliage dry.'],
        'sources' => ['https://ipm.ucanr.edu/agriculture/tomato/', 'https://www.vegetables.cornell.edu/pest-management/disease-factsheets/'],
    ],

];
