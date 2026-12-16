document.getElementById("copierURL").addEventListener("click", function() {
    navigator.clipboard.writeText(window.location.href)
        .then(() => {
            alert("Lien copié !");
        })
        .catch(err => {
            console.error("Erreur lors de la copie :", err);
        });
});