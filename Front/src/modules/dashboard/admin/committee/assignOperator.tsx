import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { affectToComite } from "@/services/commitee";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Button, Form, Modal, Select, Typography, message } from "antd";
import { useEffect } from "react";
import { useIntl } from "react-intl";

const { Title } = Typography;
const { Option } = Select;

const AssignOperator: React.FC<AssignOperatorProps> = ({ visible, onCancel, comiteToAssign, listoperator }) => {
  const queryClient = useQueryClient();
  const [form] = Form.useForm();
  const intl = useIntl();

  const { mutate } = useMutation({
    mutationFn: async (data: any) => {
      return await affectToComite(comiteToAssign?.id, data);
    },
    onSuccess: (res) => {
      message.success(res?.data?.message);
      queryClient.invalidateQueries({ queryKey: ["listcomitelist"] });
      onCancel();
    },
    onError: (error: any) => {
      const errorMessage =
        error?.response?.data?.message || intl.formatMessage({ id: "error.generic" });
      message.error(errorMessage);
    },
  });

  const handleAssign = () => {
    form
      .validateFields()
      .then((values) => {
        mutate({ userIds: values.operators });
      })
      .catch(() => {
        message.error(intl.formatMessage({ id: "form.selectAtLeastOneUser" }));
      });
  };

  useEffect(() => {
    if (comiteToAssign?.users?.length) {
      const userIds = comiteToAssign.users.map((user: any) => user.id);
      form.setFieldsValue({ operators: userIds });
    } else {
      form.setFieldsValue({ operators: [] });
    }
  }, [comiteToAssign, form]);

  return (
    <Modal
      closable={true}
      open={visible}
      onCancel={onCancel}
      centered
      maskClosable={true}
      footer={null}
    >
      <Title level={3}>{intl.formatMessage({ id: 'committeeList.modalassign.title' })}</Title>
      <Form
        requiredMark={customizeRequiredMark}
        form={form}
        layout="vertical"
      >
        <Form.Item name="operators" label={intl.formatMessage({ id: 'committeeList.modaladdedit.label.intervenants' })}>
          <Select
            mode="multiple"
            placeholder={intl.formatMessage({ id: 'committeeList.modaladdedit.placeholder.intervenants' })}
            className="w-100"
            loading={!listoperator}
            allowClear
            optionFilterProp="children"
          >
            {listoperator?.map((admin: any) => (
              <Option key={admin.id} value={admin.id}>
                {admin.firstname} {admin.lastname}
              </Option>
            ))}
          </Select>
        </Form.Item>

        <div className="d-flex justify-content-center gap-2 mt-4">
          <Button onClick={onCancel}>{intl.formatMessage({ id: 'categorieList.modaladdedit.button.cancel' })}</Button>
          <Button type="primary" className="standard-button" onClick={handleAssign}>
            {intl.formatMessage({ id: 'committeeList.modalassign.btn.add' })}
          </Button>
        </div>
      </Form>
    </Modal>
  );
};

export default AssignOperator;
