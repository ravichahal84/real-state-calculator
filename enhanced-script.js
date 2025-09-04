jQuery(document).ready(function($) {
    let calculationHistory = [];
    
    // Tab switching with smooth transitions - FIXED
    $('.tab-header').click(function() {
        if ($(this).hasClass('active')) return;
        
        // Update tab headers
        $('.tab-header').removeClass('active');
        $(this).addClass('active');
        
        // Get the tab ID and update content
        var tabId = $(this).data('tab');
        
        // Hide all tab content first
        $('.tab-content').removeClass('active');
        
        // Show the selected tab content
        $('#' + tabId).addClass('active');
        
        // REMOVED AUTO-FOCUS to prevent scrolling
        // Focus only when user interacts with the form
    });

    // Clear form functionality
    $('.btn-clear').click(function() {
        var form = $(this).closest('form');
        form[0].reset();
        form.find('.result').empty();
        // Remove any error classes when clearing
        form.find('input').removeClass('error invalid');
        form.find('input').first().focus();
    });

    // Enhanced form submission with better UX - FIXED
    $('.calculator-form').submit(function(e) {
        e.preventDefault();
        
        var form = $(this);
        var resultContainer = form.find('.result');
        var calculatorType = form.data('type');
        var submitBtn = form.find('.btn-calculate');
        
        // Validate required fields
        var isValid = true;
        form.find('input[required]').each(function() {
            if (!$(this).val() || parseFloat($(this).val()) <= 0) {
                isValid = false;
                $(this).addClass('error').focus();
                return false;
            } else {
                $(this).removeClass('error');
            }
        });
        
        if (!isValid) {
            displayError(resultContainer, 'Please fill in all required fields with valid values.');
            return;
        }
        
        // Disable button and show loading state
        var originalText = submitBtn.html();
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Calculating...');
        
        // Show calculating state
        resultContainer.html('<div class="calculating">Calculating your results...</div>');
        
        // Prepare form data
        var formData = form.serialize();
        formData += '&action=calculate_' + calculatorType;
        formData += '&nonce=' + realEstateCalculator.nonce;
        
        $.ajax({
            url: realEstateCalculator.ajaxurl,
            type: 'POST',
            data: formData,
            dataType: 'json',
            timeout: 10000,
            success: function(response) {
                if (response.success && response.data) {
                    displayResult(resultContainer, response.data, calculatorType, form.serializeArray());
                    addToHistory(calculatorType, form.serializeArray(), response.data);
                } else {
                    var errorMsg = response.data || 'Calculation failed. Please try again.';
                    displayError(resultContainer, errorMsg);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', xhr.responseText);
                var errorMsg = 'Calculation failed. ';
                if (status === 'timeout') {
                    errorMsg += 'Request timed out.';
                } else {
                    errorMsg += 'Please check your connection and try again.';
                }
                displayError(resultContainer, errorMsg);
            },
            complete: function() {
                // Re-enable button with original text
                submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });

    // Display enhanced results - FIXED
    function displayResult(container, data, type, formData) {
        if (!data || typeof data.result === 'undefined') {
            displayError(container, 'Invalid calculation result');
            return;
        }
        
        var statusClass = data.status || 'good';
        var result = parseFloat(data.result) || 0;
        var progressWidth = Math.min(Math.abs(result), 100);
        
        // Adjust progress bar for different calculation types
        if (type === 'dti' && result > 50) progressWidth = 100;
        if (type === 'lvr' && result > 100) progressWidth = 100;
        
        var resultHtml = `
            <div class="result-card ${statusClass}">
                <div class="result-label">${getResultLabel(type)}</div>
                <div class="result-value">
                    ${result}%
                    ${getStatusIcon(statusClass)}
                </div>
                <div class="result-message">
                    <i class="fas fa-info-circle"></i>
                    ${data.message || 'Calculation completed'}
                </div>
                <div class="result-progress">
                    <div class="result-progress-bar ${statusClass}" style="width: 0%"></div>
                </div>
            </div>
        `;
        
        container.html(resultHtml);
        
        // Animate progress bar
        setTimeout(function() {
            container.find('.result-progress-bar').css('width', Math.min(progressWidth, 100) + '%');
        }, 100);
    }

    // Display error messages
    function displayError(container, message) {
        container.html(`<div class="error"><i class="fas fa-exclamation-triangle"></i> ${message}</div>`);
    }

    // Get result labels
    function getResultLabel(type) {
        var labels = {
            'lvr': 'Loan to Value Ratio',
            'dti': 'Debt to Income Ratio',
            'gross_yield': 'Gross Rental Yield',
            'net_yield': 'Net Rental Yield'
        };
        return labels[type] || 'Result';
    }

    // Get status icons
    function getStatusIcon(status) {
        var icons = {
            'excellent': '<i class="fas fa-star" style="color: #059669;"></i>',
            'good': '<i class="fas fa-check-circle" style="color: #10b981;"></i>',
            'warning': '<i class="fas fa-exclamation-triangle" style="color: #f59e0b;"></i>',
            'danger': '<i class="fas fa-times-circle" style="color: #ef4444;"></i>'
        };
        return icons[status] || '';
    }

    // Add calculation to history
    function addToHistory(type, formData, result) {
        var calculation = {
            type: type,
            timestamp: new Date().toLocaleString(),
            inputs: {},
            result: result
        };
        
        // Extract input values
        formData.forEach(function(item) {
            if (item.name !== 'action' && item.name !== 'nonce') {
                calculation.inputs[item.name] = item.value;
            }
        });
        
        calculationHistory.unshift(calculation);
        
        // Keep only last 10 calculations
        if (calculationHistory.length > 10) {
            calculationHistory = calculationHistory.slice(0, 10);
        }
        
        updateHistoryDisplay();
        
        // Show history section if it's hidden
        if (calculationHistory.length === 1) {
            $('.calculator-history').slideDown();
        }
    }

    // Update history display
    function updateHistoryDisplay() {
        var historyContainer = $('.history-list');
        var html = '';
        
        calculationHistory.forEach(function(calc, index) {
            var typeLabel = getResultLabel(calc.type);
            var inputsText = formatInputsForHistory(calc.type, calc.inputs);
            var result = calc.result.result || 0;
            
            html += `
                <div class="history-item">
                    <strong>${typeLabel}:</strong> ${result}% 
                    <span style="color: #6b7280; font-size: 12px;">(${calc.timestamp})</span>
                    <br>
                    <small style="color: #9ca3af;">${inputsText}</small>
                </div>
            `;
        });
        
        historyContainer.html(html || '<p style="color: #6b7280; text-align: center;">No calculations yet</p>');
    }

    // Format inputs for history display
    function formatInputsForHistory(type, inputs) {
        var formatted = [];
        for (var key in inputs) {
            var label = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
            var value = inputs[key];
            if (!isNaN(value)) {
                value = formatNumber(value);
            }
            formatted.push(`${label}: $${value}`);
        }
        return formatted.join(', ');
    }

    // Format numbers with commas
    function formatNumber(num) {
        return parseFloat(num).toLocaleString('en-US');
    }

    // Clear history
    $('.btn-clear-history').click(function() {
        if (confirm('Are you sure you want to clear all calculation history?')) {
            calculationHistory = [];
            updateHistoryDisplay();
            $('.calculator-history').slideUp();
        }
    });

    // Keyboard shortcuts
    $(document).keydown(function(e) {
        // Alt + 1-4 for tab switching
        if (e.altKey && e.which >= 49 && e.which <= 52) {
            e.preventDefault();
            var tabIndex = e.which - 49;
            $('.tab-header').eq(tabIndex).click();
        }
        
        // Ctrl + Enter to submit active form
        if (e.ctrlKey && e.which === 13) {
            e.preventDefault();
            $('.tab-content.active form').submit();
        }
        
        // Escape to clear active form
        if (e.which === 27) {
            $('.tab-content.active .btn-clear').click();
        }
    });

    // IMPROVED Input validation - only validate on actual user input
    $('input[type="number"]').on('input', function() {
        var $input = $(this);
        $input.removeClass('error invalid');
    });

    // Only validate on blur if user has entered something
    $('input[type="number"]').on('blur', function() {
        var $input = $(this);
        var value = $input.val();
        
        // Only validate if user has actually entered something
        if (value !== '' && value !== null) {
            var numValue = parseFloat(value);
            var min = parseFloat($input.attr('min'));
            
            if (numValue < min) {
                $input.addClass('error');
                setTimeout(function() {
                    $input.removeClass('error');
                }, 2000);
            }
        }
    });

    // REMOVED auto-focus initialization that was causing scroll

    // Prevent form submission on Enter key in input fields (optional)
    $('input').keypress(function(e) {
        if (e.which === 13) {
            e.preventDefault();
            $(this).closest('form').submit();
        }
    });

    // Add loading animation CSS if not present
    if ($('.calculating').length === 0) {
        $('<style>.calculating::before { content: ""; width: 20px; height: 20px; border: 2px solid #2196F3; border-top: 2px solid transparent; border-radius: 50%; animation: spin 1s linear infinite; margin-right: 10px; display: inline-block; } @keyframes spin { to { transform: rotate(360deg); } }</style>').appendTo('head');
    }
});