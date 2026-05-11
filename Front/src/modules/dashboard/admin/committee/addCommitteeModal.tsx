import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { addComite, updateComite } from "@/services/commitee";
import { getOperatorList } from "@/services/user";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button, Form, Input, message, Modal, Select, Typography } from "antd";
import { useEffect } from "react";
import { useIntl } from "react-intl";

const { Option } = Select;
const { Title } = Typography;

const AddGroupModal: React.FC<AddComiteModalProps> = ({
  visible,
  onClose,
  groupToEdit,
  cohortId
}) => {
  const [form] = Form.useForm();
  const queryClient = useQueryClient();
  const intl = useIntl();

  const { data: listoperator } = useQuery({
    queryKey: ["listoperator", cohortId],
    queryFn: () => getOperatorList({ cohortId: cohortId ? Number(cohortId) : undefined, compact: true }),
  });

  const { mutate: submitComite, isPending } = useMutation({
    mutationFn: async (data: any) => {
      if (groupToEdit?.id) {
        return updateComite(groupToEdit.id, data);
      } else {
        return addComite(data, Number(cohortId));
      }
    },
    onSuccess: () => {
      message.success(
        intl.formatMessage({
          id: groupToEdit
            ? "committeeList.message.success.edit"
            : "committeeList.message.success.add",
        })
      );
      queryClient.invalidateQueries({ queryKey: ["listcomitelist"] });
      form.resetFields();
      onClose();
    },
    onError: (error: any) => {
      message.error(error.response.data.message);
    },
  });
  useEffect(() => {
    if (visible && groupToEdit) {
      form.setFieldsValue({
        name: groupToEdit.name,
        description: groupToEdit.description,
        userIds: groupToEdit.users?.map((u: any) => u.id) || [],
      });
    } else if (visible) {
      form.resetFields();
    }
  }, [visible, groupToEdit, form]);

  const onFinish = (values: any) => {
    const payload = {
      name: values.name,
      description: values.description,
      userIds: values.userIds || [],
      cohortId: Number(cohortId),
    };
    submitComite(payload);
  };

  return (
    <Modal closable={true} maskClosable={true} open={visible} footer={null} centered onCancel={onClose} >
      <Title level={2}>
        {groupToEdit ? intl.formatMessage({ id: 'committeeList.modaladdedit.titleedit' }) : intl.formatMessage({ id: 'committeeList.modaladdedit.titleadd' })}
      </Title>
      <Form requiredMark={customizeRequiredMark} form={form} layout="vertical" onFinish={onFinish}>
        <Form.Item
          name="name"
          label={intl.formatMessage({ id: 'committeeList.modaladdedit.label.name' })}
          rules={[{ required: true, message: intl.formatMessage({ id: 'committeeList.modaladdedit.required.name' }) }]}
        >
          <Input placeholder={intl.formatMessage({ id: 'committeeList.modaladdedit.placeholder.name' })} />
        </Form.Item>

        <Form.Item name="description" label="Description">
          <Input placeholder={intl.formatMessage({ id: 'committeeList.modaladdedit.placeholder.description' })} />
        </Form.Item>

        <Form.Item name="userIds" label={intl.formatMessage({ id: 'committeeList.modaladdedit.label.intervenants' })} >
          <Select
            mode="multiple"
            placeholder={intl.formatMessage({ id: 'committeeList.modaladdedit.placeholder.intervenants' })}
            loading={!listoperator}
            optionFilterProp="children"
          >
            {listoperator?.map((operator: any) => (
              <Option key={operator.id} value={operator.id}>
                {operator.firstname} {operator.lastname}
              </Option>
            ))}
          </Select>
        </Form.Item>

        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button onClick={onClose}>Annuler</Button>
          <Button type="primary" className="standard-button" htmlType="submit" loading={isPending}>
            {groupToEdit ? intl.formatMessage({ id: 'categorieList.modaladdedit.button.submit.edit' }) : intl.formatMessage({ id: 'categorieList.modaladdedit.button.submit.add' })}
          </Button>
        </div>
      </Form>
    </Modal>
  );
};

export default AddGroupModal;
