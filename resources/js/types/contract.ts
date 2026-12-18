/**
 * Contrato de props entre o backend (Inertia) e as paginas.
 * Fonte: docs/arquitetura.md, secao "Props".
 */

export type GroupSummary = {
    code: string;
    name: string;
    rules: string | null;
    gift_value_cents: number | null;
    location: string | null;
    join_deadline: string | null;
    event_date: string;
    has_password: boolean;
    locked: boolean;
    drawn: boolean;
    draw_version: number;
    participants_count: number;
};

export type Wish = {
    id: number;
    title: string;
    description: string | null;
    links: string[];
};

export type MessageSide = 'giver' | 'receiver';

export type Message = {
    id: number;
    side: MessageSide;
    body: string;
    /** So a data (YYYY-MM-DD): o horario exato nao e guardado. */
    created_at: string;
};

export type GiftStatus = 'none' | 'bought' | 'shipped' | 'received';

export type Gift = {
    status: GiftStatus;
    tracking_code: string | null;
};

export type PersonRef = { id: string; name: string };

export type JoinGroupInfo = {
    name: string;
    has_password: boolean;
    joinable: boolean;
    reason: string | null;
};

export type JoinPageProps = {
    code: string | null;
    group: JoinGroupInfo | null;
};

export type OrganizerParticipant = {
    id: string;
    name: string;
    /** null depois do sorteio: o organizador nao ve. */
    wishes_count: number | null;
    has_address: boolean | null;
};

export type Exclusion = { id: number; a: PersonRef; b: PersonRef };

export type Feasibility = {
    feasible: boolean;
    blocked_names: string[];
    /** Pessoas com um unico destino possivel (sorteio previsivel). Opcional ate o backend publicar. */
    forced_names?: string[];
};

export type OrganizerPageProps = {
    group: GroupSummary;
    admin_url: string;
    join_url: string;
    min_participants: number;
    participants: OrganizerParticipant[];
    exclusions: Exclusion[];
    feasibility: Feasibility;
};

export type MyProfile = {
    name: string;
    wishes: Wish[];
    address: string | null;
    delivery_notes: string | null;
};

export type Receiving = { gift: Gift; messages: Message[] };

export type DrawnMatch = {
    name: string;
    wishes: Wish[];
    address: string | null;
    delivery_notes: string | null;
    gift: Gift;
    messages: Message[];
};

export type ParticipantPageProps = {
    group: GroupSummary;
    personal_url: string;
    just_joined: boolean;
    me: MyProfile;
    participants: string[];
    /** Restricoes do grupo, para transparencia. Opcional ate o backend publicar. */
    exclusions?: { a: string; b: string }[];
    receiving: Receiving | null;
    /** Opcional do Inertia: nao vem na carga inicial; buscar com router.reload({ only: ['match'] }). */
    match?: DrawnMatch | null;
};

export type PrivacyPageProps = { contact: string | null };

export type ErrorPageProps = { status: number };

/** Campos editaveis do grupo (criar e editar). */
export type GroupFormData = {
    name: string;
    rules: string;
    gift_value_cents: number | null;
    location: string;
    join_deadline: string;
    event_date: string;
};
