import { ref } from 'vue';

const isOpen = ref(false);
const targetAccount = ref(null);

export function useWhatsappPicker() {
    function openAccountOrder(account) {
        targetAccount.value = account;
        isOpen.value = true;
    }

    function openGeneralContact() {
        targetAccount.value = null;
        isOpen.value = true;
    }

    function closePicker() {
        isOpen.value = false;
    }

    return {
        isOpen,
        targetAccount,
        openAccountOrder,
        openGeneralContact,
        closePicker,
    };
}
