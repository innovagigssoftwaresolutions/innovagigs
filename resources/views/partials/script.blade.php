
{{-- scripts for charts --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

{{-- scripts for quotes on dashboard --}}
<script>
    document.addEventListener("DOMContentLoaded", () => {
    const quotes = [
        {
            text: "Code is like humor. When you have to explain it, it’s bad.",
            author: "Cory House"
        },
        {
            text: "First, solve the problem. Then, write the code.",
            author: "John Johnson"
        },
        {
            text: "Any fool can write code that a computer can understand. Good programmers write code that humans can understand.",
            author: "Martin Fowler"
        },
        {
            text: "Programs must be written for people to read, and only incidentally for machines to execute.",
            author: "Harold Abelson"
        },
        {
            text: "Simplicity is the soul of efficiency.",
            author: "Austin Freeman"
        }
    ];

    const quoteBox = document.getElementById("quoteBox");
    if (!quoteBox) return;
    let index = 0;

    function changeQuote() {
        // fade out
        quoteBox.style.opacity = 0;

        setTimeout(() => {
            index = (index + 1) % quotes.length;
            quoteBox.innerHTML = `“${quotes[index].text}” — <strong>${quotes[index].author}</strong>`;
            // fade in
            quoteBox.style.opacity = 1;
        }, 1000);
    }

    // Change every 30 minutes (30 * 60 * 1000)
    setInterval(changeQuote, 10000);
});
</script>