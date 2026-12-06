document.addEventListener('DOMContentLoaded', function () {
    const snowContainer = document.createElement('div');
    document.body.appendChild(snowContainer);

    for (let i = 0; i < 30; i++) {
        const snowflake = document.createElement('div');
        snowflake.className = 'snowflake';
        snowflake.innerHTML = '❆';
        snowflake.style.left = Math.random() * window.innerWidth + 'px';
        snowflake.style.animationDuration = 5 + Math.random() * 5 + 's';
        snowflake.style.fontSize = 10 + Math.random() * 20 + 'px';
        snowflake.style.opacity = 0.5 + Math.random() * 0.5;
        snowContainer.appendChild(snowflake);
    }
});