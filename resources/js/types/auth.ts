export type Role = 'admin' | 'operator';

export type User = {
    id: number;
    username: string;
    name: string;
    email: string;
    role: Role;
};

export type Auth = {
    user: User;
};
