(function () {
	const toast = document.getElementById("jcore-copy-toast");
	if (!toast) return;

	let timeout;

	// Delegated, so rows that Quick Edit replaces keep working.
	document.addEventListener("click", (event) => {
		const button = event.target.closest(".jcore-copy-slug");
		if (!button) return;
		event.preventDefault();
		const text = button.textContent;
		navigator.clipboard
			.writeText(text)
			.then(() => {
				toast.classList.add("show");
				clearTimeout(timeout);
				timeout = setTimeout(() => {
					toast.classList.remove("show");
				}, 2000);
			})
			.catch((error) => {
				console.error("Failed to copy text to clipboard:", error);
				alert("Copy to clipboard failed. Please copy manually.");
				});
	});
})();
