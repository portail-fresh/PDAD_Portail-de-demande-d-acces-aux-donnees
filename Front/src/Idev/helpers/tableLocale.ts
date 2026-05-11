import { IntlShape } from "react-intl";

export const getAntdTableLocale = (intl: IntlShape) => ({
  emptyText: intl.formatMessage({ id: "table.emptyText", defaultMessage: "No data" }),
  triggerDesc: intl.formatMessage({ id: "table.triggerDesc", defaultMessage: "Click to sort descending" }),
  triggerAsc: intl.formatMessage({ id: "table.triggerAsc", defaultMessage: "Click to sort ascending" }),
  cancelSort: intl.formatMessage({ id: "table.cancelSort", defaultMessage: "Cancel sorting" }),
});
