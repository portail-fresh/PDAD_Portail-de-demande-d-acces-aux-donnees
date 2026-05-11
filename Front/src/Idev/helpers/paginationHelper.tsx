import { SorterResult, TablePaginationConfig } from "antd/es/table/interface";

export type SortOrder = "ASC" | "DESC" | undefined;

export interface ParsedSorter {
  field?: string;
  order?: SortOrder;
}

/**
 * Analyse le paramètre de tri retourné par Ant Design.
 * Ant Design peut retourner un objet ou un tableau (dans le cas du tri multiple).
 * Cette fonction extrait le premier champ trié (si présent) et le convertit au format attendu.
 */
export const parseSorter = (
  sorterParam: SorterResult<any> | SorterResult<any>[]
): ParsedSorter => {
  const sorter = Array.isArray(sorterParam) ? sorterParam[0] : sorterParam;

  if (sorter?.field && sorter?.order) {
    return {
      field: sorter.field as string,
      order: sorter.order === "ascend" ? "ASC" : "DESC",
    };
  }

  return {};
};

/**
 * Met à jour les paramètres de l'URL avec les informations de pagination et de tri.
 * Cela permet de synchroniser l'état de la table avec les paramètres dans l'URL.
 */
export const updateSearchParams = (
  originalParams: URLSearchParams,
  current: number,
  size: number,
  sorter?: ParsedSorter
): URLSearchParams => {
  const newParams = new URLSearchParams(originalParams.toString());

  // Met à jour la page actuelle et le nombre d'éléments par page
  newParams.set("nbPage", current.toString());
  newParams.set("itemsPerPage", size.toString());

  // Met à jour les paramètres de tri si disponibles, sinon les supprime
  if (sorter?.field && sorter?.order) {
    newParams.set("orderBy", sorter.field);
    newParams.set("direction", sorter.order);
  } else {
    newParams.delete("orderBy");
    newParams.delete("direction");
  }

  return newParams;
};

/**
 * Fonction principale à appeler lors d’un changement de table (changement de page ou tri).
 * Elle met à jour les états locaux, le tri, et synchronise les paramètres dans l'URL.
 */
export const handleAntTableChange = (
  pagination: TablePaginationConfig,
  sorterParam: SorterResult<any> | SorterResult<any>[],
  searchParams: URLSearchParams,
  setCurrentPage: (page: number) => void,
  setPageSize: (size: number) => void,
  setSorter: (sorter: ParsedSorter) => void,
  replaceUrl: (url: string) => void
) => {
  const current = pagination.current ?? 1;
  const size = pagination.pageSize ?? 10;

  // Met à jour les états internes
  setCurrentPage(current);
  setPageSize(size);

  // Analyse le tri et le stocke
  const parsedSorter = parseSorter(sorterParam);
  setSorter(parsedSorter);

  // Met à jour l'URL avec les nouveaux paramètres
  const newParams = updateSearchParams(searchParams, current, size, parsedSorter);
  replaceUrl(`?${newParams.toString()}`);
};
