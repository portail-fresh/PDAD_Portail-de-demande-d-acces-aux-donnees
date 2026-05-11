import { personalDomains } from "@/Idev/constants/AppConst";
import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { getComiteList } from "@/services/commitee";
import { addOperator, getAffiliatedStructures, updateOperator } from "@/services/user";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button, Form, Input, message, Modal, Select, Typography } from "antd";
import { useEffect } from "react";
import { useIntl } from "react-intl";

const { Option } = Select;
const { Title } = Typography;
const AddOperatorModal: React.FC<AddOperatorModalProps> = ({ visible, onClose, operatorToEdit, cohortId }) => {
  const [form] = Form.useForm(); // Ant Design form instance
  const queryClient = useQueryClient();
  const { data: listaffiliated } = useQuery({
    queryKey: ["listaffiliated"],
    queryFn: () => getAffiliatedStructures(),
  });
  const intl = useIntl();

  const { data: listcomitelist } = useQuery({
    queryKey: ["listcomitelist", cohortId],
    queryFn: () => getComiteList({
      cohortId: cohortId ? Number(cohortId) : undefined,
      compact: true
    }),
  });
  const { mutate: submitOperator, isPending } = useMutation({
    mutationFn: async (data: any) => {
      if (operatorToEdit?.id) {
        return updateOperator(operatorToEdit.id, data);
      } else {
        return addOperator(data);
      }
    },
    onSuccess: (res: any) => {
      message.success(res?.data?.message);
      queryClient.invalidateQueries({ queryKey: ["listoperator"] });
      form.resetFields();
      onClose();
    },
    onError: (error: any) => {
      message.error(error?.response?.data?.message);
    },
  });

  useEffect(() => {
    if (visible && operatorToEdit) {
      form.setFieldsValue({
        firstname: operatorToEdit.firstname,
        lastname: operatorToEdit.lastname,
        email: operatorToEdit.email,
        committeeIds: operatorToEdit.committees?.map((u: any) => u.id) || [],
        affiliatedStructureIds: operatorToEdit.affiliatedStructures?.map((u: any) => u.id) || [],
      });
    } else if (visible) {
      form.resetFields();
    }
  }, [visible, operatorToEdit, form]);

  const onFinish = (values: any) => {
    const payload = {
      ...values, cohortId: Number(cohortId),
    }
    submitOperator(payload);
  };

  return (
    <Modal
      closable={true}
      open={visible}
      onCancel={onClose}
      footer={null}
      maskClosable={true}
    >
      <Title level={2}>{operatorToEdit ? intl.formatMessage({ id: "ModifyIntervenant.title" }) : intl.formatMessage({ id: "AddIntervenat.title" })}</Title>

      <Form requiredMark={customizeRequiredMark} form={form} layout="vertical" onFinish={onFinish}>
        <div className="row">
          <div className="col-md-6">
            <Form.Item
              name="lastname"
              label={intl.formatMessage({ id: "register.form.label.lastName" })}
              rules={[
                {
                  required: true,
                  message: "Nom est requis !"
                },
                {
                  pattern: /^[A-Za-zÀ-ÖØ-öø-ÿ\s-]+$/,
                  message: intl.formatMessage({ id: "updateProfile.form.noSpecialChars" }),
                },
                {
                  pattern: /^(?=.{2,50}$)(?=(?:.*[A-Za-zÀ-ÖØ-öø-ÿ]){2,}).*$/,
                  message: intl.formatMessage({ id: "updateProfile.form.lastname.length" })
                }
              ]}
            >
              <Input placeholder={intl.formatMessage({ id: "register.form.label.lastName" })} />
            </Form.Item>
          </div>
          <div className="col-md-6">
            <Form.Item
              name="firstname"
              label={intl.formatMessage({ id: "register.form.label.firstName" })}
              rules={[
                {
                  required: true,
                  message: "Prénom est requis !"
                },
                {
                  pattern: /^[A-Za-zÀ-ÖØ-öø-ÿ\s-]+$/,
                  message: intl.formatMessage({
                    id: 'updateProfile.form.noSpecialChars',
                  }),
                },
                {
                  pattern: /^(?=.{2,50}$)(?=(?:.*[A-Za-zÀ-ÖØ-öø-ÿ]){2,}).*$/,
                  message: intl.formatMessage({ id: "updateProfile.form.firstname.length" }),
                }
              ]}
            >
              <Input placeholder={intl.formatMessage({ id: "register.form.label.firstName" })} />
            </Form.Item>
          </div>
          <div className="col-md-12">
            <Form.Item
              name="email"
              label="Email"
              rules={[
                {
                  required: true,
                  message: intl.formatMessage({ id: "form.emailRequired" }),
                },
                {
                  type: "email",
                  message: intl.formatMessage({ id: "form.emailInvalid" }),
                }
              ]}
            >
              <Input placeholder="Email" />
            </Form.Item>
          </div>
          <div className="col-md-6">
            <Form.Item
              name="affiliatedStructureIds"
              label={intl.formatMessage({ id: "updateProfile.label.structure" })}
              rules={[
                {
                  required: true,
                  message: intl.formatMessage({ id: "form.structureRequired" }),
                },
              ]}>
              <Select
                mode="multiple"
                placeholder={intl.formatMessage({ id: "updateProfile.label.structure" })}
                optionFilterProp="children"
              >
                {listaffiliated?.data?.map((affi: any) => (
                  <Option key={affi.id} value={affi.id}>
                    {affi.designation}
                  </Option>
                ))}
              </Select>
            </Form.Item>
          </div>
          <div className="col-md-6">
            <Form.Item name="committeeIds" label={intl.formatMessage({ id: "OperatorList.comité" })}>
              <Select
                mode="multiple"
                placeholder={intl.formatMessage({ id: "OperatorList.comité" })}
                optionFilterProp="children"
              >
                {listcomitelist?.map((comite: any) => (
                  <Option key={comite.id} value={comite.id}>
                    {comite.name}
                  </Option>
                ))}
              </Select>
            </Form.Item>
          </div>
        </div>
        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button onClick={onClose}>{intl.formatMessage({ id: "updateProfile.modal.button.cancel" })}</Button>
          <Button
            type="primary"
            className="standard-button"
            htmlType="submit"
            disabled={isPending}
            loading={isPending}
          >
            {operatorToEdit ? intl.formatMessage({ id: "cohortDetails.button.edit" }) : intl.formatMessage({ id: "adminList.modaladdedit.button.submit" })}
          </Button>
        </div>
      </Form>
    </Modal>
  );
};

export default AddOperatorModal;
