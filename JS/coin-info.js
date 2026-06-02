// coin-info.js - handles popup for coin details
function showPopup(title, text) {
    document.getElementById('popup-title').textContent = title;
    document.getElementById('popup-text').textContent = text;
    document.getElementById('popup').style.display = 'block';
}

function closePopup() {
    document.getElementById('popup').style.display = 'none';
}

// Close popup when clicking outside
window.onclick = function(event) {
    const popup = document.getElementById('popup');
    if (event.target == popup) {
        popup.style.display = 'none';
    }
}