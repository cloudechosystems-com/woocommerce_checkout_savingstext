<?php
/**
 * Plugin Name: CE Checkout Savings Row (MU)
 * Description: Shows "Your savings on this order" on the WooCommerce checkout totals.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'woocommerce_review_order_before_order_total', 'ce_show_checkout_savings_row' );
function ce_show_checkout_savings_row() {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) return;

    $cart          = WC()->cart;
    $sale_savings  = 0.0;

    // Savings from sale prices (regular vs current line subtotal)
    foreach ( $cart->get_cart() as $cart_item ) {
        if ( empty( $cart_item['data'] ) || ! is_a( $cart_item['data'], 'WC_Product' ) ) continue;

        $product       = $cart_item['data'];
        $qty           = isset( $cart_item['quantity'] ) ? (int) $cart_item['quantity'] : 1;
        $regular_price = $product->get_regular_price();

        // Current line subtotal is excl. tax, before coupons.
        $line_subtotal = (float) $cart_item['line_subtotal'];

        if ( $regular_price !== '' ) {
            // Calculate "regular total" excl. tax
            $regular_total = (float) wc_get_price_excluding_tax( $product, [
                'qty'   => $qty,
                'price' => $regular_price,
            ] );

            if ( $regular_total > $line_subtotal ) {
                $sale_savings += ( $regular_total - $line_subtotal );
            }
        }
    }

    // Savings from coupons (excl. tax)
    $coupon_discount = (float) $cart->get_discount_total();

    $savings = $sale_savings + $coupon_discount;

    if ( $savings <= 0 ) return;

    echo '<tr class="order-savings">
            <th style="color:#2e7d32;font-weight:600;font-size:18px;">' . esc_html__( 'Your Savings on this Order', 'woocommerce' ) . '</th>
            <td class="order-savings-amount" style="color:#2e7d32;font-weight:600;">' . wc_price( $savings ) . '</td>
          </tr>';
}
