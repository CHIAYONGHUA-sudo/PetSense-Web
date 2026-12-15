// dashboard.js
document.addEventListener('DOMContentLoaded', function() {
    // 这个例子是按钮点击提示
    const buttons = document.querySelectorAll('.action-btn');
    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            // 你可以改成自己的交互逻辑
            alert('按钮被点击了: ' + btn.textContent);
        });
    });
});
