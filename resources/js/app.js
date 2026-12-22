//

// Tell the shopper when an update fails, instead of leaving the page looking idle.
document.addEventListener('livewire:init', () => {
    const notify = (message) => window.dispatchEvent(new CustomEvent('toast', { detail: { message } }));

    window.Livewire.interceptRequest(({ onFailure }) => {
        onFailure(() => notify('Could not connect. Check your internet and try again.'));
    });
});
