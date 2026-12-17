<?php

return [

    'crops' => [
        'Apple' => 'Apple',
        'Blueberry' => 'Blueberry',
        'Cherry' => 'Cherry',
        'Corn (maize)' => 'Corn (maize)',
        'Grape' => 'Grape',
        'Orange' => 'Orange',
        'Peach' => 'Peach',
        'Bell Pepper' => 'Bell Pepper',
        'Potato' => 'Potato',
        'Raspberry' => 'Raspberry',
        'Soybean' => 'Soybean',
        'Squash' => 'Squash',
        'Strawberry' => 'Strawberry',
        'Tomato' => 'Tomato',
    ],

    'diseases' => [
        'Apple___Apple_scab' => 'Apple Scab',
        'Apple___Black_rot' => 'Black Rot',
        'Apple___Cedar_apple_rust' => 'Cedar Apple Rust',
        'Apple___healthy' => 'Healthy',
        'Blueberry___healthy' => 'Healthy',
        'Cherry_(including_sour)___Powdery_mildew' => 'Powdery Mildew',
        'Cherry_(including_sour)___healthy' => 'Healthy',
        'Corn_(maize)___Cercospora_leaf_spot Gray_leaf_spot' => 'Cercospora Leaf Spot / Gray Leaf Spot',
        'Corn_(maize)___Common_rust_' => 'Common Rust',
        'Corn_(maize)___Northern_Leaf_Blight' => 'Northern Leaf Blight',
        'Corn_(maize)___healthy' => 'Healthy',
        'Grape___Black_rot' => 'Black Rot',
        'Grape___Esca_(Black_Measles)' => 'Esca (Black Measles)',
        'Grape___Leaf_blight_(Isariopsis_Leaf_Spot)' => 'Leaf Blight (Isariopsis Leaf Spot)',
        'Grape___healthy' => 'Healthy',
        'Orange___Haunglongbing_(Citrus_greening)' => 'Huanglongbing (Citrus Greening)',
        'Peach___Bacterial_spot' => 'Bacterial Spot',
        'Peach___healthy' => 'Healthy',
        'Pepper,_bell___Bacterial_spot' => 'Bacterial Spot',
        'Pepper,_bell___healthy' => 'Healthy',
        'Potato___Early_blight' => 'Early Blight',
        'Potato___Late_blight' => 'Late Blight',
        'Potato___healthy' => 'Healthy',
        'Raspberry___healthy' => 'Healthy',
        'Soybean___healthy' => 'Healthy',
        'Squash___Powdery_mildew' => 'Powdery Mildew',
        'Strawberry___Leaf_scorch' => 'Leaf Scorch',
        'Strawberry___healthy' => 'Healthy',
        'Tomato___Bacterial_spot' => 'Bacterial Spot',
        'Tomato___Early_blight' => 'Early Blight',
        'Tomato___Late_blight' => 'Late Blight',
        'Tomato___Leaf_Mold' => 'Leaf Mold',
        'Tomato___Septoria_leaf_spot' => 'Septoria Leaf Spot',
        'Tomato___Spider_mites Two-spotted_spider_mite' => 'Two-Spotted Spider Mite',
        'Tomato___Target_Spot' => 'Target Spot',
        'Tomato___Tomato_Yellow_Leaf_Curl_Virus' => 'Tomato Yellow Leaf Curl Virus',
        'Tomato___Tomato_mosaic_virus' => 'Tomato Mosaic Virus',
        'Tomato___healthy' => 'Healthy',
    ],

    'pathogens' => [
        'fungal' => [
            'summary' => 'A fungal disease pattern is possible.',
            'organic' => [
                'Remove badly affected leaves or fruit and destroy them away from the crop.',
                'Improve airflow and keep foliage dry; use a labelled organic product if needed.',
            ],
            'chemical' => [
                'Use a locally registered fungicide for this crop and disease, following the label exactly.',
                'Rotate active ingredients and respect the pre-harvest interval.',
            ],
            'prevention' => [
                'Rotate crops and remove infected plant debris.',
                'Avoid overhead irrigation and prolonged leaf wetness.',
            ],
        ],
        'oomycete' => [
            'summary' => 'A fast-spreading water-mould (late blight type) pattern is possible.',
            'organic' => [
                'Remove and destroy infected plants immediately; do not compost them.',
                'Use copper-based products preventively where locally permitted.',
            ],
            'chemical' => [
                'Act quickly with a labelled late-blight fungicide programme.',
                'Follow local disease alerts and resistance-management guidance.',
            ],
            'prevention' => [
                'Use certified seed and resistant varieties.',
                'Avoid overhead irrigation and dense planting.',
            ],
        ],
        'bacterial' => [
            'summary' => 'A bacterial disease pattern is possible.',
            'organic' => [
                'Remove infected material and avoid working with wet plants.',
                'Copper-based products can slow spread where locally registered.',
            ],
            'chemical' => [
                'Bacterial diseases are difficult to cure; use only locally approved products.',
                'Follow resistance-management and residue rules.',
            ],
            'prevention' => [
                'Use certified disease-free seed and transplants.',
                'Sanitise tools and avoid overhead irrigation.',
            ],
        ],
        'viral' => [
            'summary' => 'A viral disease pattern is possible.',
            'organic' => [
                'Remove infected plants and control the insect vector with approved methods.',
                'Use insect-proof nets, traps and reflective mulches where practical.',
            ],
            'chemical' => [
                'There is no chemical cure for the virus; manage the vector with labelled products.',
                'Follow local resistance-management guidance.',
            ],
            'prevention' => [
                'Use resistant varieties and certified virus-free planting material.',
                'Control weeds and vectors around the crop.',
            ],
        ],
        'pest' => [
            'summary' => 'A pest (mite) pattern is possible.',
            'organic' => [
                'Spray leaf undersides with water and use insecticidal soap or neem oil per label.',
                'Encourage natural predators and avoid broad-spectrum insecticides.',
            ],
            'chemical' => [
                'Use a labelled miticide only when thresholds are exceeded.',
                'Rotate modes of action to prevent resistance.',
            ],
            'prevention' => [
                'Keep plants well watered and reduce dust.',
                'Monitor leaf undersides regularly.',
            ],
        ],
        'healthy' => [
            'summary' => 'No disease pattern was identified by this model.',
            'organic' => [],
            'chemical' => [],
            'prevention' => [
                'Continue routine crop monitoring.',
                'This result does not guarantee the plant is disease-free.',
            ],
        ],
    ],

    'status' => [
        'healthy' => 'Healthy pattern',
        'disease_detected' => 'Potential disease detected',
        'low_confidence' => 'Low confidence — possible result',
        'no_leaf' => 'No leaf detected',
        'unsupported_crop' => 'Crop not supported by the model',
        'unsupported' => 'Unsupported image',
    ],

    'messages' => [
        'prediction_ok' => 'Image analysed successfully.',
        'disclaimer' => 'AI screening result only. Confirm with a qualified agricultural expert before taking crop-treatment decisions.',
        'not_a_leaf' => 'This is not a plant leaf picture. Please upload a close-up photo of a single crop leaf in natural light.',
        'unsupported_crop' => 'This looks like a plant leaf, but the crop is not one of the 14 crops this model was trained on. The result below is an AI visual opinion, not a trained-model result. Confirm with a local agricultural expert.',
        'looks_like' => 'The image looks like: :subject',
        'models_disagree' => 'The trained model and the AI visual check disagree, so treat this as a hint only. Other possibilities are listed below.',
        'vision_unavailable' => 'The AI visual check was unavailable, so this result is less reliable. Non-leaf photos may not be detected.',
        'low_confidence' => 'The model is not confident. Treat this as a hint, not a diagnosis. Try a clearer, closer photo.',
        'healthy_advice' => [
            'No disease pattern was identified by this model.',
            'Continue routine crop monitoring.',
            'This result does not guarantee the plant is disease-free.',
        ],
        'capture_tips' => [
            'Fill the frame with one leaf and avoid busy backgrounds.',
            'Use natural daylight and keep the leaf in focus.',
            'Try another image or consult a local agricultural expert.',
        ],
        'quality' => [
            'blur' => 'The image looks blurry. Hold the phone steady and tap to focus.',
            'dark' => 'The image is too dark. Move to better light.',
            'bright' => 'The image is overexposed. Avoid direct harsh sunlight.',
            'good' => 'Image quality looks usable.',
            'no_leaf' => 'No clear leaf region was detected; the whole image was used.',
        ],
        'english_details' => 'Detailed management notes are available in English below.',
    ],

];
