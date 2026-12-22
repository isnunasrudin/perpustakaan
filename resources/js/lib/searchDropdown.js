export function scrollSearchOption(listId, index) {
    const list = document.getElementById(listId);
    const option = document.getElementById(`${listId}-${index}`);

    if (!list || !option) {
        return;
    }

    const listRect = list.getBoundingClientRect();
    const optionRect = option.getBoundingClientRect();

    if (optionRect.top < listRect.top) {
        list.scrollTop += optionRect.top - listRect.top;
    } else if (optionRect.bottom > listRect.bottom) {
        list.scrollTop += optionRect.bottom - listRect.bottom;
    }
}
