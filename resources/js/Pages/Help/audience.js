/**
 * Who a help section is for. Each receives ctx = { user, isStaff, can(permission) };
 * user is null for visitors who are not signed in.
 * Hiding a section is for relevance only: none of the help text is secret.
 */
export const everyone = () => true;
export const signedIn = ({ user }) => !!user;
export const staff = ({ isStaff }) => isStaff;
export const allowed = (permission) => ({ can }) => can(permission);
