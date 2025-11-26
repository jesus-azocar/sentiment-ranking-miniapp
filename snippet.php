function call_gemini_sentiment_api(string $text_to_classify) {
   
    $api_key = getenv("GEMINI_API_KEY"); // or replace with your own Gemini API key 
    if (!$api_key) {
        return "Error: GEMINI_API_KEY not found.";
    }

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $api_key;
    
    $body_data = [
        'contents' => [
            ['role' => 'user', 'parts' => [
                ['text' => "Please rate the following text with POSITIVE, NEGATIVE or NEUTRAL. Text: " . $text_to_classify]
            ]]
        ]
    ];
 
    $args = [
        'body'    => json_encode($body_data),
        'headers' => [
            'Content-Type' => 'application/json',
        ],
        'timeout'     => 30, // Tiempo de espera
        'blocking'    => true, // Esperar la respuesta
        'data_format' => 'body',
    ];
 
    $response = wp_remote_post($url, $args);
 
    if (is_wp_error($response)) {
        return "Connection Error (WP HTTP API): " . $response->get_error_message();
    }
    
    $response_code = wp_remote_retrieve_response_code($response);
    if ($response_code !== 200) {
		die(var_dump($response));
        return "API Error (Code " . $response_code . "): " . wp_remote_retrieve_response_message($response);
    }
 
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
 
    if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
        $classification = $data['candidates'][0]['content']['parts'][0]['text'];
        return "Comment Rating: <strong>" . esc_html(strtoupper($classification)) . "</strong>";
    }

    return "Error: Gemini API response not valid or incomplete.";
}

function sentiment_classifier_shortcode() {
    ob_start();  
    $result_message = '';
 
    if (isset($_POST['sentiment_submit'])) { 
        if (
            ! isset($_POST['sentiment_nonce_field']) 
            || ! wp_verify_nonce($_POST['sentiment_nonce_field'], 'sentiment_form_action')
        ) {
            $result_message = '<p style="color: red;">Security error during form submitting.</p>';
        } else { 
            $input_text = sanitize_textarea_field($_POST['text_to_analyze']);

            if (!empty($input_text)) { 
                $result_message = call_gemini_sentiment_api($input_text);
            } else {
                $result_message = '<p style="color: orange;">Please input some comment to analyze.</p>';
            }
        }
    }
    ?>
    <div class="sentiment-classifier-lab" style="
        background-color: #111; padding: 25px; border-radius: 8px; 
        color: #fff; max-width: 600px; margin: 0 auto;
    ">
        <h2>Sentiment Ranker (Demo)</h2>
        <p>Input any text or comment to rank the sentiment.</p>
        
        <form method="post" action="<?php echo $_SERVER['REQUEST_URI']; ?>">
            <textarea 
                name="text_to_analyze" 
                rows="5" 
                placeholder="Write here your comment..."
                required 
                style="width: 100%; padding: 10px; margin-bottom: 15px; background: #333; color: #fff; border: 1px solid #555;"
            ><?php echo isset($_POST['text_to_analyze']) ? esc_textarea($_POST['text_to_analyze']) : ''; ?></textarea>
            
            <?php wp_nonce_field('sentiment_form_action', 'sentiment_nonce_field'); ?>
            <input type="hidden" name="action" value="sentiment_analysis_action">

            <button 
                type="submit" 
                name="sentiment_submit" 
                style="
                    background-color: #ff00ff; color: #000; padding: 10px 20px; 
                    border: none; border-radius: 4px; cursor: pointer; 
                    font-weight: bold; transition: background-color 0.3s;
                "
            >Rate with AI</button>
        </form>

        <?php if (!empty($result_message)) : ?>
            <div style="margin-top: 20px; padding: 15px; border: 1px dashed #ff00ff; color: #fff;">
                <?php echo $result_message; ?>
            </div>
        <?php endif; ?>

    </div>
    <?php 
    return ob_get_clean();
}

add_shortcode('gemini_sentiment_rating', 'sentiment_classifier_shortcode');
