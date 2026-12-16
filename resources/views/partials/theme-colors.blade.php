@if (showroom_has_custom_color())
    @php($theme = showroom_color_palette())
    <style id="showroom-theme-colors">
        :root {
            --brand: {{ $theme['light']['brand'] }};
            --brand-dark: {{ $theme['light']['brand_dark'] }};
            --brand-soft: {{ $theme['light']['brand_soft'] }};
            --gold-text: {{ $theme['light']['gold_text'] }};
            --gold-light: {{ $theme['light']['gold_light'] }};
            --brand-rgb: {{ $theme['light']['brand_rgb'] }};
            --on-brand: {{ $theme['light']['on_brand'] }};
            --on-gold-light: {{ $theme['light']['on_gold_light'] }};
            --card-hover-border: {{ $theme['light']['card_hover_border'] }};
            --auth-gradient: {{ $theme['light']['auth_gradient'] }};
        }

        html[data-theme="dark"] {
            --brand: {{ $theme['dark']['brand'] }};
            --brand-dark: {{ $theme['dark']['brand_dark'] }};
            --brand-soft: {{ $theme['dark']['brand_soft'] }};
            --gold-text: {{ $theme['dark']['gold_text'] }};
            --gold-light: {{ $theme['dark']['gold_light'] }};
            --brand-rgb: {{ $theme['dark']['brand_rgb'] }};
            --on-brand: {{ $theme['dark']['on_brand'] }};
            --on-gold-light: {{ $theme['dark']['on_gold_light'] }};
            --card-hover-border: {{ $theme['dark']['card_hover_border'] }};
            --auth-gradient: {{ $theme['dark']['auth_gradient'] }};
        }
    </style>
@endif
