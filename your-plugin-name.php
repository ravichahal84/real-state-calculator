<?php
/*
Plugin Name: Enhanced Real Estate Calculator
Description: A modern, feature-rich calculator with LVR, DTI, Gross Yield, and Net Yield calculations.
Version: 2.0
Author: EasyMortgage
*/

defined('ABSPATH') or die('Direct access not allowed');

// Calculation functions with enhanced feedback
function calculate_lvr($loan_amount, $property_value) {
    if ($property_value == 0) return ['result' => 0, 'status' => 'error', 'message' => 'Property value cannot be zero'];
    
    $lvr = round(($loan_amount / $property_value) * 100, 2);
    $status = 'good';
    $message = 'Excellent LVR - Low risk';
    
    if ($lvr > 80) {
        $status = 'warning';
        $message = 'High LVR - Consider mortgage insurance';
    }
    if ($lvr > 95) {
        $status = 'danger';
        $message = 'Very high LVR - High risk';
    }
    
    return ['result' => $lvr, 'status' => $status, 'message' => $message];
}

function calculate_dti($monthly_debt, $monthly_income) {
    if ($monthly_income == 0) return ['result' => 0, 'status' => 'error', 'message' => 'Monthly income cannot be zero'];
    
    $dti = round(($monthly_debt / $monthly_income) * 100, 2);
    $status = 'good';
    $message = 'Excellent DTI - Very manageable debt';
    
    if ($dti > 36) {
        $status = 'warning';
        $message = 'High DTI - Consider reducing debt';
    }
    if ($dti > 50) {
        $status = 'danger';
        $message = 'Very high DTI - Debt may be unmanageable';
    }
    
    return ['result' => $dti, 'status' => $status, 'message' => $message];
}

function calculate_gross_yield($annual_rent, $property_price) {
    if ($property_price == 0) return ['result' => 0, 'status' => 'error', 'message' => 'Property price cannot be zero'];
    
    $yield = round(($annual_rent / $property_price) * 100, 2);
    $status = 'warning';
    $message = 'Low yield - Consider capital growth potential';
    
    if ($yield > 5) {
        $status = 'good';
        $message = 'Good yield - Solid rental return';
    }
    if ($yield > 8) {
        $status = 'excellent';
        $message = 'Excellent yield - Very strong rental return';
    }
    
    return ['result' => $yield, 'status' => $status, 'message' => $message];
}

function calculate_net_yield($annual_rent, $property_price, $annual_expenses) {
    if ($property_price == 0) return ['result' => 0, 'status' => 'error', 'message' => 'Property price cannot be zero'];
    
    $net_income = $annual_rent - $annual_expenses;
    $yield = round(($net_income / $property_price) * 100, 2);
    $status = 'warning';
    $message = 'Low net yield - High expenses or low rent';
    
    if ($yield > 3) {
        $status = 'good';
        $message = 'Good net yield - Profitable after expenses';
    }
    if ($yield > 6) {
        $status = 'excellent';
        $message = 'Excellent net yield - Very profitable investment';
    }
    if ($yield < 0) {
        $status = 'danger';
        $message = 'Negative yield - Property is losing money';
    }
    
    return ['result' => $yield, 'status' => $status, 'message' => $message];
}

// Enqueue scripts and styles
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_style('real-estate-calculator-css', plugin_dir_url(__FILE__) . 'enhanced-style.css', [], '2.0');
    wp_enqueue_script('real-estate-calculator-js', plugin_dir_url(__FILE__) . 'enhanced-script.js', ['jquery'], '2.0', true);
    
    // Add Font Awesome for icons
    wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css');
    
    wp_localize_script('real-estate-calculator-js', 'realEstateCalculator', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('real_estate_calculator_nonce')
    ]);
});

// AJAX handlers
add_action('wp_ajax_calculate_lvr', 'handle_calculator_ajax');
add_action('wp_ajax_nopriv_calculate_lvr', 'handle_calculator_ajax');
add_action('wp_ajax_calculate_dti', 'handle_calculator_ajax');
add_action('wp_ajax_nopriv_calculate_dti', 'handle_calculator_ajax');
add_action('wp_ajax_calculate_gross_yield', 'handle_calculator_ajax');
add_action('wp_ajax_nopriv_calculate_gross_yield', 'handle_calculator_ajax');
add_action('wp_ajax_calculate_net_yield', 'handle_calculator_ajax');
add_action('wp_ajax_nopriv_calculate_net_yield', 'handle_calculator_ajax');

function handle_calculator_ajax() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'real_estate_calculator_nonce')) {
        wp_send_json_error('Security check failed');
        return;
    }
    
    $action = str_replace('calculate_', '', $_POST['action']);
    $result_data = null;
    $error = '';
    
    switch ($action) {
        case 'lvr':
            $loan = floatval($_POST['loan_amount']);
            $value = floatval($_POST['property_value']);
            if ($loan > 0 && $value > 0) {
                $result_data = calculate_lvr($loan, $value);
            } else {
                $error = 'Please enter valid loan amount and property value';
            }
            break;
            
        case 'dti':
            $debt = floatval($_POST['monthly_debt']);
            $income = floatval($_POST['monthly_income']);
            if ($debt >= 0 && $income > 0) {
                $result_data = calculate_dti($debt, $income);
            } else {
                $error = 'Please enter valid debt and income values';
            }
            break;
            
        case 'gross_yield':
            $rent = floatval($_POST['annual_rent']);
            $price = floatval($_POST['property_price']);
            if ($rent > 0 && $price > 0) {
                $result_data = calculate_gross_yield($rent, $price);
            } else {
                $error = 'Please enter valid rent and price values';
            }
            break;
            
        case 'net_yield':
            $rent = floatval($_POST['annual_rent']);
            $price = floatval($_POST['property_price']);
            $expenses = floatval($_POST['annual_expenses']);
            if ($rent > 0 && $price > 0 && $expenses >= 0) {
                $result_data = calculate_net_yield($rent, $price, $expenses);
            } else {
                $error = 'Please enter valid input values';
            }
            break;
            
        default:
            $error = 'Invalid calculation type';
            break;
    }
    
    if ($error) {
        wp_send_json_error($error);
    } else {
        wp_send_json_success($result_data);
    }
    
    wp_die();
}

// Enhanced shortcode with tooltips and better structure
add_shortcode('real_estate_calculator', function() {
    ob_start(); ?>
    <div class="real-estate-calculator">
        <div class="calculator-header">
            <h2><i class="fas fa-calculator"></i> Real Estate Calculator</h2>
            <p>Calculate key real estate metrics with professional accuracy</p>
        </div>
        
        <div class="calculator-tabs">
            <div class="tab-header active" data-tab="lvr">
                <i class="fas fa-percentage"></i>
                <span>LVR</span>
                <div class="tooltip">Loan to Value Ratio - measures loan amount against property value</div>
            </div>
            <div class="tab-header" data-tab="dti">
                <i class="fas fa-chart-line"></i>
                <span>DTI</span>
                <div class="tooltip">Debt to Income Ratio - compares monthly debt to income</div>
            </div>
            <div class="tab-header" data-tab="gross-yield">
                <i class="fas fa-coins"></i>
                <span>Gross Yield</span>
                <div class="tooltip">Gross rental yield before expenses</div>
            </div>
            <div class="tab-header" data-tab="net-yield">
                <i class="fas fa-hand-holding-usd"></i>
                <span>Net Yield</span>
                <div class="tooltip">Net rental yield after all expenses</div>
            </div>
        </div>
        
        <div class="calculator-content">
            <!-- LVR Calculator -->
            <div id="lvr" class="tab-content active">
                <div class="calculator-card">
                    <h3><i class="fas fa-home"></i> Loan to Value Ratio Calculator</h3>
                    <form class="calculator-form" data-type="lvr">
                        <div class="form-group">
                            <label><i class="fas fa-dollar-sign"></i> Loan Amount</label>
                            <input type="number" name="loan_amount" required min="1" step="0.01" placeholder="Enter loan amount">
                            <span class="currency">$</span>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-building"></i> Property Value</label>
                            <input type="number" name="property_value" required min="1" step="0.01" placeholder="Enter property value">
                            <span class="currency">$</span>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-calculate">
                                <i class="fas fa-percentage"></i> Calculate LVR
                            </button>
                            <button type="button" class="btn-clear">
                                <i class="fas fa-times"></i> Clear
                            </button>
                        </div>
                        <div class="result"></div>
                    </form>
                </div>
            </div>
            
            <!-- DTI Calculator -->
            <div id="dti" class="tab-content">
                <div class="calculator-card">
                    <h3><i class="fas fa-chart-line"></i> Debt to Income Ratio Calculator</h3>
                    <form class="calculator-form" data-type="dti">
                        <div class="form-group">
                            <label><i class="fas fa-credit-card"></i> Monthly Debt Payments</label>
                            <input type="number" name="monthly_debt" required min="0" step="0.01" placeholder="Enter monthly debt">
                            <span class="currency">$</span>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-money-bill-wave"></i> Monthly Income</label>
                            <input type="number" name="monthly_income" required min="1" step="0.01" placeholder="Enter monthly income">
                            <span class="currency">$</span>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-calculate">
                                <i class="fas fa-chart-line"></i> Calculate DTI
                            </button>
                            <button type="button" class="btn-clear">
                                <i class="fas fa-times"></i> Clear
                            </button>
                        </div>
                        <div class="result"></div>
                    </form>
                </div>
            </div>
            
            <!-- Gross Yield Calculator -->
            <div id="gross-yield" class="tab-content">
                <div class="calculator-card">
                    <h3><i class="fas fa-coins"></i> Gross Rental Yield Calculator</h3>
                    <form class="calculator-form" data-type="gross_yield">
                        <div class="form-group">
                            <label><i class="fas fa-key"></i> Annual Rental Income</label>
                            <input type="number" name="annual_rent" required min="1" step="0.01" placeholder="Enter annual rent">
                            <span class="currency">$</span>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-home"></i> Property Purchase Price</label>
                            <input type="number" name="property_price" required min="1" step="0.01" placeholder="Enter property price">
                            <span class="currency">$</span>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-calculate">
                                <i class="fas fa-coins"></i> Calculate Gross Yield
                            </button>
                            <button type="button" class="btn-clear">
                                <i class="fas fa-times"></i> Clear
                            </button>
                        </div>
                        <div class="result"></div>
                    </form>
                </div>
            </div>
            
            <!-- Net Yield Calculator -->
            <div id="net-yield" class="tab-content">
                <div class="calculator-card">
                    <h3><i class="fas fa-hand-holding-usd"></i> Net Rental Yield Calculator</h3>
                    <form class="calculator-form" data-type="net_yield">
                        <div class="form-group">
                            <label><i class="fas fa-key"></i> Annual Rental Income</label>
                            <input type="number" name="annual_rent" required min="1" step="0.01" placeholder="Enter annual rent">
                            <span class="currency">$</span>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-home"></i> Property Purchase Price</label>
                            <input type="number" name="property_price" required min="1" step="0.01" placeholder="Enter property price">
                            <span class="currency">$</span>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-tools"></i> Annual Expenses</label>
                            <input type="number" name="annual_expenses" required min="0" step="0.01" placeholder="Enter annual expenses">
                            <span class="currency">$</span>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-calculate">
                                <i class="fas fa-hand-holding-usd"></i> Calculate Net Yield
                            </button>
                            <button type="button" class="btn-clear">
                                <i class="fas fa-times"></i> Clear
                            </button>
                        </div>
                        <div class="result"></div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="calculator-history" style="display: none;">
            <h3><i class="fas fa-history"></i> Calculation History</h3>
            <div class="history-list"></div>
            <button class="btn-clear-history">Clear History</button>
        </div>
    </div>
    <?php return ob_get_clean();
});