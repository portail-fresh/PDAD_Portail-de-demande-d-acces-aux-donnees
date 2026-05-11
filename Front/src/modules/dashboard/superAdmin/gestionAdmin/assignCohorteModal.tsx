import { Modal, Select, Button, Form, message, Typography } from "antd";
import { useEffect } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { assignAdmin, getCohortListcompact } from "@/services/cohorte";
import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { useIntl } from "react-intl";

const { Option } = Select;
const { Title } = Typography;
interface AssignCohorteModalProps {
  visible: boolean;
  onClose: () => void;
  adminToAssign: any
}

const AssignCohorteModal: React.FC<AssignCohorteModalProps> = ({
  visible,
  onClose,
  adminToAssign,
}) => {
  const queryClient = useQueryClient();
  const [form] = Form.useForm();

  const { data: fetchedCohorte, isLoading } = useQuery({
    queryKey: ["cohortes"],
    queryFn: () => getCohortListcompact(true),
  });
  const intl = useIntl();
  const { mutate: assignMutation, isPending } = useMutation({
    mutationFn: (data: any) => assignAdmin(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["listadmin"] });
      message.success(intl.formatMessage({ id: "assignCohorteModal.message.success" }));
      form.resetFields();
      onClose();
    },
    onError: (error: any) => {
      message.error(error.response.data.message);
    },
  });

  const onFinish = (values: any) => {
    const payload = {
      userIds: [adminToAssign?.id],
      cohortIds: values.cohortIds || [],
      assignmentType: "cohorts-to-admin",
    };
    assignMutation(payload)
  };

  useEffect(() => {
    if (adminToAssign) {
      form.setFieldsValue({
        cohortIds: adminToAssign?.cohorts?.map((c: any) => c.id),
      });
    } else {
      form.resetFields();
    }
  }, [adminToAssign, form]);

  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={visible}
      onCancel={onClose}
      footer={null}
      centered
    >
      <Title level={4}>
        {intl.formatMessage({ id: 'assignCohorteModal.title' })} {adminToAssign?.firstname} {adminToAssign?.lastname}
      </Title>
      <Form requiredMark={customizeRequiredMark} form={form} layout="vertical" onFinish={onFinish}>
        <Form.Item label={intl.formatMessage({ id: 'assignCohorteModal.form.label' })} name="cohortIds">
          <Select
            mode="multiple"
            placeholder={intl.formatMessage({ id: 'assignCohorteModal.form.placeholder' })}
            loading={isLoading}
            optionFilterProp="children"
          >
            {fetchedCohorte?.map((c: any) => (
              <Option key={c.id} value={c.id} label={c.name}>
                {c.name}
              </Option>
            ))}
          </Select>
        </Form.Item>
        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button onClick={onClose}>{intl.formatMessage({ id: 'AssignModal.button.cancel' })}</Button>
          <Button type="primary" className="standard-button" htmlType="submit" loading={isPending}>
            {intl.formatMessage({ id: 'assignCohorteModal.button.submit' })}
          </Button>
        </div>
      </Form>
    </Modal>
  );
};

export default AssignCohorteModal;
