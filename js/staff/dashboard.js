// js/staff/dashboard.js
document.addEventListener('DOMContentLoaded', function() {
    
    // 1. 演示点击按钮（记录到 console）
    const buttons = document.querySelectorAll('.action-btn');
    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            console.log('Staff clicked: ' + btn.textContent.trim());
        });
    });

    // 2. 点击 Update 按钮前的确认提示
    const editLinks = document.querySelectorAll('a[href*="edit_status.php"]');
    editLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to update this pet status?')) {
                e.preventDefault(); // 取消跳转
            }
        });
    });

});