/**
 * Auto Hide Alerts
 * اختفاء رسائل التنبيه تلقائياً بعد 3 ثواني
 */

document.addEventListener('DOMContentLoaded', function() {
    // اختيار جميع رسائل التنبيه
    const alerts = document.querySelectorAll('.alert');
    
    if (alerts.length > 0) {
        alerts.forEach(function(alert) {
            // إضافة تأثير اختفاء بعد 3 ثواني
            setTimeout(function() {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                
                setTimeout(function() {
                    if (alert.parentNode) {
                        alert.remove();
                    }
                }, 500);
            }, 3000);
        });
    }
});