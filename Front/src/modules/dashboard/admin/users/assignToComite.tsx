import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { affectIntoComite } from "@/services/user";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Button, Form, Modal, Select, Typography, message } from "antd";
import { useEffect } from "react";
import { useIntl } from "react-intl";

const { Title } = Typography;
const { Option } = Select;


const AssignToComite: React.FC<any> = ({ visible, onCancel, operatorToAssign, listcomite }) => {
  const queryClient = useQueryClient();
  const [form] = Form.useForm();
  const intl = useIntl();
  const { mutate } = useMutation({
    mutationFn: async (data: any) => {
      return await affectIntoComite(operatorToAssign?.userProfileId, data);
    },
    onSuccess: (res) => {
      message.success(res?.data?.message);
      queryClient.invalidateQueries({ queryKey: ["listoperator"] });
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
        mutate({ committeeIds: values.committeeIds });
      })
      .catch(() => {
        message.error(intl.formatMessage({ id: "form.selectAtLeastOneCommittee" }));
      });
  };

  useEffect(() => {
    if (operatorToAssign?.committees) {
      const committeeIds = operatorToAssign.committees.map((c: any) => c.id);
      form.setFieldsValue({ committeeIds });
    } else {
      form.resetFields();
    }
  }, [operatorToAssign, form]);

  return (
    <Modal
      closable={true}
      open={visible}
      onCancel={onCancel}
      centered
      maskClosable={true}
      footer={null}
    >
      <Title level={3}>{intl.formatMessage({ id: 'ModalAddEditOperator.titleaffectToComitees' })}</Title>
      <Form
        requiredMark={customizeRequiredMark}
        form={form}
        layout="vertical"
      >
        <Form.Item name="committeeIds" label={intl.formatMessage({ id: 'OperatorList.comité' })}>
          <Select
            mode="multiple"
            placeholder={intl.formatMessage({ id: 'OperatorList.comité' })}
            className="w-100"
            loading={!listcomite}
            allowClear
            optionFilterProp="children"
          >
            {listcomite?.map((comite: any) => (
              <Option key={comite.id} value={comite.id}>
                {comite.name}
              </Option>
            ))}
          </Select>
        </Form.Item>

        <div className="d-flex justify-content-center gap-2 mt-4">
          <Button onClick={onCancel}>{intl.formatMessage({ id: 'adminList.modaladdedit.button.cancel' })}</Button>
          <Button type="primary" className="standard-button" onClick={handleAssign}>
            {intl.formatMessage({ id: 'adminList.modaladdedit.button.submit' })}
          </Button>
        </div>
      </Form>
    </Modal>
  );
};

export default AssignToComite;
