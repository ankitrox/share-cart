export const getStatus = ( state ) => state.status;
export const isOpen = ( state ) => state.status !== 'closed';
export const getView = ( state ) => state.view;
export const getCart = ( state ) => state.cart;
export const getError = ( state ) => state.error;
export const getNotice = ( state ) => state.notice;
export const isBusy = ( state ) => state.busy;
export const getVerification = ( state ) => state.verification;
