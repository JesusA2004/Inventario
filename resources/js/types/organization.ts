export type OrgTab = 'empresas' | 'sucursales' | 'areas' | 'personas';

/** `from_people`: llegó desde People y es de solo lectura. */
type Origin = { from_people: boolean };

export type CompanyRow = Origin & {
    id: number;
    name: string;
    legal_name: string | null;
    code: string | null;
    color: string | null;
    logo_url: string | null;
    active: boolean;
    branches_count: number;
    assets_count: number;
};

export type BranchRow = Origin & {
    id: number;
    name: string;
    code: string | null;
    address: string | null;
    city: string | null;
    state: string | null;
    phone: string | null;
    company_id: number;
    company: string | null;
    active: boolean;
    assets_count: number;
};

export type DepartmentRow = Origin & {
    id: number;
    name: string;
    code: string | null;
    company_id: number | null;
    company: string | null;
    active: boolean;
    people_count: number;
};

export type PersonRow = Origin & {
    id: number;
    name: string;
    employee_number: string | null;
    position: string | null;
    email: string | null;
    phone: string | null;
    company_id: number;
    branch_id: number | null;
    department_id: number | null;
    company: string | null;
    branch: string | null;
    department: string | null;
    active: boolean;
    assets_count: number;
};

export type OrgRow = CompanyRow | BranchRow | DepartmentRow | PersonRow;

export type OrgOptions = {
    companies: { id: number; name: string }[];
    branches: { id: number; name: string; company_id: number }[];
    departments: { id: number; name: string; company_id: number | null }[];
};
